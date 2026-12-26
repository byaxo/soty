package app.soty;

import android.content.ContentProvider;
import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.MatrixCursor;
import android.net.Uri;
import android.os.ParcelFileDescriptor;
import android.provider.OpenableColumns;

import java.io.File;
import java.io.FileNotFoundException;
import java.io.IOException;
import java.nio.file.Files;
import java.util.UUID;

/** Presta a Instagram una imagen, y solo esa: nadie más puede abrirla ni ver qué otras hay. */
public class StoryProvider extends ContentProvider {
    private static final long KEEP = 60 * 60 * 1000;

    static Uri put(Context context, byte[] png) throws IOException {
        File folder = folder(context);
        folder.mkdirs();
        // Instagram puede leerla más tarde, así que no se borra al volver, sino al compartir otra.
        for (File old : folder.listFiles()) {
            if (System.currentTimeMillis() - old.lastModified() > KEEP) old.delete();
        }
        String name = UUID.randomUUID() + ".png";
        Files.write(new File(folder, name).toPath(), png);
        return new Uri.Builder().scheme("content").authority("app.soty.historias").path(name).build();
    }

    private static File folder(Context context) {
        return new File(context.getCacheDir(), "historias");
    }

    private File file(Uri uri) throws FileNotFoundException {
        String name = uri.getLastPathSegment();
        if (name == null || !name.matches("[0-9a-f-]{36}\\.png")) throw new FileNotFoundException();
        return new File(folder(getContext()), name);
    }

    @Override
    public ParcelFileDescriptor openFile(Uri uri, String mode) throws FileNotFoundException {
        return ParcelFileDescriptor.open(file(uri), ParcelFileDescriptor.MODE_READ_ONLY);
    }

    @Override
    public Cursor query(Uri uri, String[] projection, String selection, String[] args, String order) {
        MatrixCursor cursor = new MatrixCursor(new String[] {OpenableColumns.DISPLAY_NAME, OpenableColumns.SIZE});
        try {
            cursor.addRow(new Object[] {"soty.png", file(uri).length()});
        } catch (FileNotFoundException e) {
            // Sin filas: no existe.
        }
        return cursor;
    }

    @Override
    public String getType(Uri uri) {
        return "image/png";
    }

    @Override
    public boolean onCreate() {
        return true;
    }

    @Override
    public Uri insert(Uri uri, ContentValues values) {
        throw new UnsupportedOperationException();
    }

    @Override
    public int update(Uri uri, ContentValues values, String selection, String[] args) {
        throw new UnsupportedOperationException();
    }

    @Override
    public int delete(Uri uri, String selection, String[] args) {
        throw new UnsupportedOperationException();
    }
}
