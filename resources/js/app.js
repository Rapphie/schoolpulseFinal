import "./bootstrap";
import * as bootstrap from "bootstrap";
window.bootstrap = bootstrap;
import.meta.glob(["../fonts/**"]);
import Chart from "chart.js/auto";
window.Chart = Chart;

// Layout behaviour (previously ~800 lines of inline <script> in base.blade.php).
import "./layout/clock";
import "./layout/sidebar";
import "./layout/runtime";
import "./layout/modal-state";
import "./layout/oral-participation-selector";
import "./layout/async-export";
