package app.soty;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.ContentValues;
import android.content.Intent;
import android.graphics.Bitmap;
import android.net.Uri;
import android.os.Bundle;
import android.os.SystemClock;
import android.provider.MediaStore;
import android.text.TextUtils;
import android.util.Base64;
import android.util.Log;
import android.view.View;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.RenderProcessGoneDetail;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Toast;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;

/**
 * La web de soty en su propia ventana, con lo que un navegador no puede hacer:
 * abrir Instagram con la imagen ya puesta en la historia.
 */
public class MainActivity extends Activity {
    private static final String INSTAGRAM = "com.instagram.android";
    private static final int PICK_FILE = 1;
    private static final int STORY = 2;
    private static final byte[] PNG = {(byte) 0x89, 'P', 'N', 'G', '\r', '\n', 0x1a, '\n'};

    private static final String OFFLINE = """
            <!DOCTYPE html><html lang="es"><meta name="viewport" content="width=device-width"><title>Sin conexión</title>
            <style>
                body { margin: 0; min-height: 100vh; display: grid; place-content: center; gap: 24px; padding: 32px; box-sizing: border-box; background: #2400a9; color: #fff; font: 18px/1.5 sans-serif }
                h1, p { margin: 0 }
                a { justify-self: start; padding: 14px 26px; border-radius: 99px; background: #fff; color: #000; font-weight: 600; text-decoration: none }
            </style>
            <h1>No llegamos a soty</h1><p>Comprueba tu conexión y vuelve a intentarlo.</p><a href="{url}">Reintentar</a></html>
            """;

    private WebView web;
    private String site;
    private ValueCallback<Uri[]> picked;
    private static long lastLoss = -60_000;

    /** La página que había cuando Android cerró el proceso que la pinta. */
    private String lost;
    /** La página abierta es la nuestra. Sin eso, el puente no hace nada. */
    private volatile boolean ours;

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        site = getString(R.string.site);
        web = new WebView(this);
        web.setBackgroundColor(getColor(R.color.fondo));
        setContentView(web);

        WebSettings settings = web.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setAllowFileAccess(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, false);

        web.setWebViewClient(new Pages());
        web.setWebChromeClient(new FilePicker());
        web.addJavascriptInterface(new Bridge(), "sotyApp");
        web.setDownloadListener((url, agent, disposition, type, length) -> {
            if (isOurs(Uri.parse(url))) new Thread(() -> download(url, URLUtil.guessFileName(url, disposition, type), type)).start();
        });

        String page = state == null ? null : state.getString("page");
        if (state == null || page != null || web.restoreState(state) == null) web.loadUrl(page == null ? site : page);
    }

    @Override
    protected void onSaveInstanceState(Bundle state) {
        super.onSaveInstanceState(state);
        if (lost == null) web.saveState(state);
        else state.putString("page", lost);
    }

    @Override
    protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
    }

    @Override
    public void onBackPressed() {
        if (web.canGoBack()) web.goBack();
        else super.onBackPressed();
    }

    @Override
    protected void onActivityResult(int request, int result, Intent data) {
        if (request != PICK_FILE || picked == null) return;
        picked.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(result, data));
        picked = null;
    }

    private boolean isOurs(Uri uri) {
        return site.equals(uri.getScheme() + "://" + uri.getEncodedAuthority());
    }

    private void open(Intent intent) {
        try {
            startActivity(intent);
        } catch (ActivityNotFoundException e) {
            Toast.makeText(this, "No hay ninguna app para abrir esto.", Toast.LENGTH_LONG).show();
        }
    }

    /** Lo que la web puede pedir a la app. Se llama fuera del hilo de la interfaz. */
    private class Bridge {
        /** Abre Instagram con la imagen. `appId` es el de Meta: sin él, Instagram no acepta ir directo a la historia. */
        @JavascriptInterface
        public boolean story(String base64, String appId) {
            if (!ours) return false;
            try {
                byte[] png = Base64.decode(base64, Base64.DEFAULT);
                for (int i = 0; i < PNG.length; i++) {
                    if (png[i] != PNG[i]) return false;
                }
                Uri image = StoryProvider.put(MainActivity.this, png);
                runOnUiThread(() -> openInstagram(image, appId));
                return true;
            } catch (IOException | IllegalArgumentException | ArrayIndexOutOfBoundsException e) {
                Log.w("soty", "historia", e);
                return false;
            }
        }

        /** Guarda en la galería o en Descargas: aquí los enlaces de descarga del navegador no funcionan. */
        @JavascriptInterface
        public boolean save(String base64, String name, String type) {
            if (!ours) return false;
            try {
                store(Base64.decode(base64, Base64.DEFAULT), name, type);
                return true;
            } catch (IOException | RuntimeException e) {
                Log.w("soty", "guardar", e);
                return false;
            }
        }
    }

    private void openInstagram(Uri image, String appId) {
        boolean installed = getPackageManager().getLaunchIntentForPackage(INSTAGRAM) != null;
        if (installed && appId != null && appId.matches("[0-9]{5,20}")) {
            Intent story = new Intent("com.instagram.share.ADD_TO_STORY")
                    .setPackage(INSTAGRAM)
                    .setDataAndType(image, "image/png")
                    .putExtra("source_application", appId)
                    .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
            try {
                startActivityForResult(story, STORY);
                return;
            } catch (ActivityNotFoundException e) {
                Log.w("soty", "Instagram ya no admite ADD_TO_STORY", e);
            }
        }
        // Sin el número de Meta, Instagram pregunta dónde ponerla. Sin Instagram, el menú de siempre.
        Intent send = new Intent(Intent.ACTION_SEND)
                .setType("image/png")
                .putExtra(Intent.EXTRA_STREAM, image)
                .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
        send.setClipData(ClipData.newRawUri(null, image));
        if (installed) send.setPackage(INSTAGRAM);
        open(Intent.createChooser(send, null));
    }

    private void store(byte[] data, String name, String type) throws IOException {
        boolean image = type.startsWith("image/");
        ContentValues values = new ContentValues();
        values.put(MediaStore.MediaColumns.DISPLAY_NAME, name);
        values.put(MediaStore.MediaColumns.MIME_TYPE, type);
        if (image) values.put(MediaStore.MediaColumns.RELATIVE_PATH, "Pictures/soty");
        Uri folder = image ? MediaStore.Images.Media.EXTERNAL_CONTENT_URI : MediaStore.Downloads.EXTERNAL_CONTENT_URI;
        Uri file = getContentResolver().insert(folder, values);
        if (file == null) throw new IOException("sin sitio donde guardar");
        try (OutputStream out = getContentResolver().openOutputStream(file)) {
            out.write(data);
        }
    }

    /** Lo que la web manda como archivo, por ejemplo «descargar mis datos», con la misma sesión. */
    private void download(String url, String name, String type) {
        String message = "Guardado en Descargas: " + name;
        try {
            HttpURLConnection connection = (HttpURLConnection) new URL(url).openConnection();
            connection.setInstanceFollowRedirects(false);
            connection.setRequestProperty("Cookie", CookieManager.getInstance().getCookie(url));
            if (connection.getResponseCode() != 200) throw new IOException("respuesta " + connection.getResponseCode());
            try (InputStream in = connection.getInputStream()) {
                store(in.readAllBytes(), name, type);
            }
        } catch (IOException | RuntimeException e) {
            Log.w("soty", "descarga", e);
            message = "No se ha podido descargar. Prueba otra vez.";
        }
        String text = message;
        runOnUiThread(() -> Toast.makeText(this, text, Toast.LENGTH_LONG).show());
    }

    private class Pages extends WebViewClient {
        /** Aquí dentro solo se navega por soty. Lo demás se abre en el navegador. */
        @Override
        public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
            Uri uri = request.getUrl();
            if (isOurs(uri)) return false;
            if ("https".equals(uri.getScheme()) || "http".equals(uri.getScheme()) || "mailto".equals(uri.getScheme())) {
                open(new Intent(Intent.ACTION_VIEW, uri));
            }
            return true;
        }

        @Override
        public void onPageStarted(WebView view, String url, Bitmap icon) {
            ours = isOurs(Uri.parse(url));
        }

        /** Con poca memoria, Android puede cerrar la web mientras se está en Instagram. Se vuelve a abrir donde estaba. */
        @Override
        public boolean onRenderProcessGone(WebView view, RenderProcessGoneDetail detail) {
            lost = ours ? view.getUrl() : site;
            setContentView(new View(MainActivity.this));
            view.destroy();
            // Si vuelve a caer enseguida, el fallo está en el móvil: insistir solo gastaría batería.
            boolean again = SystemClock.elapsedRealtime() - lastLoss < 10_000;
            lastLoss = SystemClock.elapsedRealtime();
            if (again) finish();
            else recreate();
            return true;
        }

        @Override
        public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
            if (!request.isForMainFrame()) return;
            String retry = isOurs(request.getUrl()) ? request.getUrl().toString() : site;
            view.loadDataWithBaseURL(null, OFFLINE.replace("{url}", TextUtils.htmlEncode(retry)), "text/html", "utf-8", null);
        }
    }

    private class FilePicker extends WebChromeClient {
        @Override
        public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback, FileChooserParams params) {
            if (picked != null) picked.onReceiveValue(null);
            picked = callback;
            try {
                startActivityForResult(params.createIntent(), PICK_FILE);
                return true;
            } catch (ActivityNotFoundException e) {
                picked = null;
                return false;
            }
        }
    }
}
