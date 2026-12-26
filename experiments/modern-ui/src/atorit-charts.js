// Charts remain opt-in. The consumer owns the canvas, labels, accessible data
// alternative, theme options and destruction when its fragment is removed.
let engine;
export async function createAtoritChart(canvas, config) {
    if (!(canvas instanceof HTMLCanvasElement)) {
        throw new TypeError('Expected chart canvas');
    }
    engine ??= import('chart.js/auto').catch(error => {
        engine = undefined;
        throw error;
    });
    const { default: Chart } = await engine;
    if (!canvas.isConnected) return null;
    Chart.getChart(canvas)?.destroy();
    return new Chart(canvas, config);
}
