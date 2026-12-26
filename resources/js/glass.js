// Placa de vidrio sobre un lienzo ya pintado: esmerila lo que tiene detrás, lo dobla en el
// borde y separa un poco los colores. Va en WebGL para que la historia salga igual en
// cualquier navegador; si no hay WebGL, la placa es translúcida y sin refracción.

const VERTEX = 'attribute vec2 p; void main() { gl_Position = vec4(p, 0., 1.); }';

const FRAGMENT = `
precision highp float;
uniform sampler2D image;
uniform vec2 size;
uniform vec4 rect;   // x, y, ancho y alto, desde arriba a la izquierda
uniform float radius;
uniform float tint;
uniform vec3 tone;

float edge(vec2 at) {
    vec2 q = abs(at - rect.xy - rect.zw * .5) - rect.zw * .5 + radius;
    return length(max(q, 0.)) + min(max(q.x, q.y), 0.) - radius;
}

vec3 look(vec2 at) { return texture2D(image, clamp(at / size, 0., 1.)).rgb; }

// Desenfoque en disco con giro áureo: 48 muestras bastan para un esmerilado sin bandas.
vec3 frost(vec2 at, float blur) {
    vec3 sum = vec3(0.);
    for (int i = 0; i < 48; i++) {
        float n = float(i) + .5;
        float a = n * 2.39996;
        sum += look(at + vec2(cos(a), sin(a)) * blur * sqrt(n / 48.));
    }
    return sum / 48.;
}

void main() {
    vec2 at = vec2(gl_FragCoord.x, size.y - gl_FragCoord.y);
    float d = edge(at);
    vec3 base = look(at);
    if (d > 0.) base *= 1. - .34 * exp(-max(edge(at - vec2(0., 26.)), 0.) / 34.);
    if (d > 1.) { gl_FragColor = vec4(base, 1.); return; }

    vec2 e = vec2(1., 0.);
    vec2 normal = vec2(edge(at + e.xy) - edge(at - e.xy), edge(at + e.yx) - edge(at - e.yx));
    normal /= max(length(normal), .0001);

    float bezel = clamp(1. + d / 46., 0., 1.); // 1 en el borde, 0 en el interior
    float bend = bezel * bezel * 96.;
    float blur = mix(26., 3., bezel);
    vec3 glass = vec3(
        frost(at - normal * bend * .88, blur).r,
        frost(at - normal * bend, blur).g,
        frost(at - normal * bend * 1.12, blur).b
    );
    glass = mix(glass, tone, tint * (1. - .55 * bezel));

    // Canto: luz arriba a la izquierda y su rebote en la esquina contraria.
    float rim = 1. - smoothstep(0., 5., -d);
    float facing = dot(normal, normalize(vec2(-.6, -.8)));
    glass += rim * (.25 + .75 * abs(facing));

    gl_FragColor = vec4(mix(glass, base, smoothstep(-1., 1., d)), 1.);
}`;

let shared;

/** Un solo contexto para todas las placas: los navegadores limitan cuántos puede haber. */
function engine() {
    if (shared && !shared.gl.isContextLost()) return shared;
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl', { alpha: false, antialias: false });
    if (!gl) throw new Error('Sin WebGL');

    const program = gl.createProgram();
    for (const [type, source] of [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]]) {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, source);
        gl.compileShader(shader);
        gl.attachShader(program, shader);
    }
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(program) || 'Sombreador no válido');
    gl.useProgram(program);

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(gl.getAttribLocation(program, 'p'));
    gl.vertexAttribPointer(gl.getAttribLocation(program, 'p'), 2, gl.FLOAT, false, 0, 0);

    gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
    for (const [name, value] of [['WRAP_S', 'CLAMP_TO_EDGE'], ['WRAP_T', 'CLAMP_TO_EDGE'], ['MIN_FILTER', 'LINEAR'], ['MAG_FILTER', 'LINEAR']]) {
        gl.texParameteri(gl.TEXTURE_2D, gl[`TEXTURE_${name}`], gl[value]);
    }
    shared = { canvas, gl, at: (name) => gl.getUniformLocation(program, name) };
    return shared;
}

/** Con `dark`, el vidrio de la barra de la web: morado muy oscuro, para texto blanco. */
export function paintGlass(ctx, { x, y, w, h, radius, dark = false }) {
    const source = ctx.canvas;
    try {
        const { canvas, gl, at } = engine();
        if (canvas.width !== source.width || canvas.height !== source.height) {
            canvas.width = source.width;
            canvas.height = source.height;
        }
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, source);
        gl.uniform2f(at('size'), canvas.width, canvas.height);
        gl.uniform4f(at('rect'), x, y, w, h);
        gl.uniform1f(at('radius'), radius);
        gl.uniform1f(at('tint'), dark ? 0.74 : 0.62);
        gl.uniform3f(at('tone'), ...(dark ? [0.05, 0.02, 0.13] : [1, 1, 1]));
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        ctx.drawImage(canvas, 0, 0);
    } catch {
        ctx.save();
        ctx.fillStyle = dark ? 'rgb(20 8 48 / 0.85)' : 'rgb(255 255 255 / 0.9)';
        ctx.beginPath();
        ctx.roundRect(x, y, w, h, radius);
        ctx.fill();
        ctx.restore();
    }
}
