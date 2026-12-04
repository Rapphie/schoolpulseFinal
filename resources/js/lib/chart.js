// Chart.js is a large dependency used by only a handful of pages. Importing it
// here (instead of from app.js) keeps it out of the global bundle: Vite emits it
// as a shared chunk that only the pages below actually load.
//
// `window.Chart` is still assigned because a few modules feature-detect it.
import Chart from 'chart.js/auto';

window.Chart = Chart;

export default Chart;
