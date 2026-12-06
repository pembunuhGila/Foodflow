#!/usr/bin/env node
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

const inputJsonPath = path.join(rootDir, 'docs', 'testing', 'peta-langkah-data.json');
const outputHtmlPath = path.join(rootDir, 'docs', 'testing', 'peta-langkah-foodflow.html');

if (!fs.existsSync(inputJsonPath)) {
  console.error(`Input dataset not found: ${inputJsonPath}`);
  process.exit(1);
}

const rawData = JSON.parse(fs.readFileSync(inputJsonPath, 'utf8'));
const safeEmbeddedJson = JSON.stringify(rawData, null, 2).replace(/</g, '\\u003c');

const html = `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Peta Langkah Scenario — FoodFlow SQA</title>
  <style>
    :root {
      --bg: #f7f7f4;
      --paper: #ffffff;
      --paper-muted: #f2f3ee;
      --ink: #17211c;
      --ink-muted: #54625a;
      --border: #dfe3dc;
      --border-strong: #c6cec3;
      --accent: #0f6b4f;
      --accent-soft: #e6f3ee;
      --accent-dark: #0a4d38;

      --crit-bg: #fef0ef;
      --crit-fg: #a1261e;
      --crit-bd: #f7c7c3;

      --high-bg: #fff5e8;
      --high-fg: #9a4a00;
      --high-bd: #f6d3a9;

      --med-bg: #eef4fc;
      --med-fg: #1d4e89;
      --med-bd: #c6daf3;

      --low-bg: #eff2ee;
      --low-fg: #4b5750;
      --low-bd: #d5dbd3;

      --ok-bg: #e7f5ee;
      --ok-fg: #0e6245;
      --ok-bd: #b7e2cd;

      --warn-bg: #fef7e0;
      --warn-fg: #875800;
      --warn-bd: #f4dc95;

      --font-sans: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      --font-serif: Georgia, 'Times New Roman', serif;
      --font-mono: 'Cascadia Mono', 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      --radius: 10px;
      --radius-sm: 6px;
      --shadow-sm: 0 1px 2px rgba(15, 33, 24, 0.04);
      --shadow-md: 0 8px 24px rgba(15, 33, 24, 0.07);
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    html {
      scroll-behavior: smooth;
      font-size: 15px;
    }

    body {
      margin: 0;
      background: var(--bg);
      color: var(--ink);
      font-family: var(--font-sans);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }

    /* Top Control Toolbar */
    .toolbar {
      position: sticky;
      top: 0;
      z-index: 60;
      background: rgba(255, 255, 255, 0.94);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--border);
      padding: 10px 20px;
    }

    .toolbar-inner {
      max-width: 1240px;
      margin: 0 auto;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
    }

    .toolbar-left {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    .brand-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      font-weight: 700;
      font-size: 0.85rem;
      letter-spacing: 0.03em;
      color: var(--accent-dark);
      background: var(--accent-soft);
      border: 1px solid var(--ok-bd);
      padding: 4px 10px;
      border-radius: 999px;
    }

    .save-status {
      font-size: 0.8rem;
      color: var(--ink-muted);
      font-family: var(--font-mono);
    }

    .save-status.dirty {
      color: var(--high-fg);
      font-weight: 600;
    }

    .toolbar-actions {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }

    button, .btn {
      font-family: var(--font-sans);
      font-size: 0.82rem;
      font-weight: 600;
      border-radius: var(--radius-sm);
      padding: 6px 12px;
      border: 1px solid var(--border-strong);
      background: var(--paper);
      color: var(--ink);
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    button:hover, .btn:hover {
      background: var(--paper-muted);
      border-color: #aeb8ab;
    }

    button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible, a:focus-visible {
      outline: 2px solid var(--accent);
      outline-offset: 2px;
    }

    .btn-primary {
      background: var(--accent);
      border-color: var(--accent);
      color: #ffffff;
    }

    .btn-primary:hover {
      background: var(--accent-dark);
      border-color: var(--accent-dark);
    }

    .btn-edit-active {
      background: #9a4a00;
      border-color: #9a4a00;
      color: #ffffff;
    }

    .btn-edit-active:hover {
      background: #7c3b00;
      border-color: #7c3b00;
    }

    .btn-danger {
      color: var(--crit-fg);
      border-color: var(--crit-bd);
      background: var(--crit-bg);
    }

    .btn-danger:hover {
      background: #fde2e0;
    }

    .btn-sm {
      padding: 4px 9px;
      font-size: 0.76rem;
    }

    .edit-banner {
      max-width: 1240px;
      margin: 12px auto 0;
      padding: 10px 16px;
      border-radius: var(--radius-sm);
      background: #fff8eb;
      border: 1px solid #f0cf88;
      color: #6b4300;
      font-size: 0.85rem;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    /* Main Page Shell */
    .page {
      max-width: 1240px;
      margin: 22px auto 64px;
      padding: 0 20px;
    }

    /* Document Header */
    .doc-header {
      background: var(--paper);
      border: 1px solid var(--border);
      border-top: 5px solid var(--accent);
      border-radius: var(--radius);
      padding: 28px 32px;
      box-shadow: var(--shadow-sm);
      margin-bottom: 20px;
    }

    .eyebrow {
      font-family: var(--font-mono);
      font-size: 0.78rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--accent);
      font-weight: 700;
      margin-bottom: 8px;
    }

    .doc-title {
      font-family: var(--font-serif);
      font-size: 2.05rem;
      line-height: 1.2;
      margin: 0 0 10px;
      color: #101914;
    }

    .doc-subtitle {
      font-size: 1rem;
      color: var(--ink-muted);
      margin: 0 0 18px;
      max-width: 920px;
    }

    .meta-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 10px 18px;
      padding-top: 14px;
      border-top: 1px solid var(--border);
      font-size: 0.8rem;
    }

    .meta-item strong {
      display: block;
      text-transform: uppercase;
      font-size: 0.68rem;
      letter-spacing: 0.06em;
      color: var(--ink-muted);
      margin-bottom: 2px;
    }

    .meta-item span {
      font-family: var(--font-mono);
      color: var(--ink);
      word-break: break-word;
    }

    /* Callout */
    .callout {
      background: var(--accent-soft);
      border: 1px solid var(--ok-bd);
      border-left: 5px solid var(--accent);
      border-radius: var(--radius);
      padding: 18px 22px;
      margin-bottom: 22px;
    }

    .callout-title {
      font-family: var(--font-mono);
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: var(--accent-dark);
      margin: 0 0 8px;
    }

    .callout p {
      margin: 6px 0;
      font-size: 0.9rem;
      color: #163327;
    }

    /* Section Card */
    .section-card {
      background: var(--paper);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 24px 26px;
      margin-bottom: 22px;
      box-shadow: var(--shadow-sm);
    }

    .section-kicker {
      font-family: var(--font-mono);
      font-size: 0.74rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--accent);
      margin-bottom: 4px;
    }

    .section-heading {
      font-family: var(--font-serif);
      font-size: 1.45rem;
      margin: 0 0 14px;
      color: var(--ink);
    }

    /* Angka Posisi Grid */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
      gap: 12px;
      margin-bottom: 18px;
    }

    .kpi-box {
      background: var(--paper-muted);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 12px 14px;
    }

    .kpi-label {
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--ink-muted);
      font-weight: 600;
    }

    .kpi-value {
      font-family: var(--font-serif);
      font-size: 1.6rem;
      font-weight: 700;
      color: var(--accent-dark);
      line-height: 1.2;
      margin: 4px 0 2px;
    }

    .kpi-sub {
      font-size: 0.76rem;
      color: var(--ink-muted);
      font-family: var(--font-mono);
    }

    /* Jump Bar */
    .jump-bar {
      background: var(--paper);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 16px 20px;
      margin-bottom: 24px;
      box-shadow: var(--shadow-sm);
    }

    .jump-title {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 12px;
    }

    .jump-pills {
      display: flex;
      flex-wrap: wrap;
      gap: 7px;
    }

    .jump-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      color: var(--ink);
      background: var(--paper-muted);
      border: 1px solid var(--border);
      border-radius: 999px;
      padding: 5px 11px;
      font-size: 0.79rem;
      font-weight: 600;
      transition: all 0.12s ease;
    }

    .jump-pill:hover {
      background: var(--accent-soft);
      border-color: var(--accent);
      color: var(--accent-dark);
    }

    .jump-pill .count {
      font-family: var(--font-mono);
      font-size: 0.72rem;
      color: var(--accent-dark);
      background: #ffffff;
      border: 1px solid var(--border);
      padding: 1px 6px;
      border-radius: 999px;
    }

    /* Module Header & Metrics */
    .module-card {
      background: var(--paper);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 24px 26px;
      margin-bottom: 26px;
      box-shadow: var(--shadow-sm);
    }

    .module-header {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      border-bottom: 1px solid var(--border);
      padding-bottom: 14px;
      margin-bottom: 16px;
    }

    .module-title {
      font-family: var(--font-serif);
      font-size: 1.5rem;
      margin: 2px 0 6px;
    }

    .module-desc {
      margin: 0 0 18px;
      color: var(--ink-muted);
      font-size: 0.93rem;
    }

    .module-metrics {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
      gap: 10px;
      margin-bottom: 18px;
    }

    .metric-cell {
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 9px 12px;
    }

    .metric-cell span {
      display: block;
      font-size: 0.71rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--ink-muted);
      font-weight: 600;
    }

    .metric-cell strong {
      font-size: 1.08rem;
      font-family: var(--font-mono);
      color: var(--ink);
    }

    /* Badges & Pills */
    .badge {
      display: inline-flex;
      align-items: center;
      font-family: var(--font-mono);
      font-size: 0.72rem;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 999px;
      border: 1px solid transparent;
      white-space: nowrap;
    }

    .badge-ok { background: var(--ok-bg); color: var(--ok-fg); border-color: var(--ok-bd); }
    .badge-warn { background: var(--warn-bg); color: var(--warn-fg); border-color: var(--warn-bd); }
    .badge-crit { background: var(--crit-bg); color: var(--crit-fg); border-color: var(--crit-bd); }
    .badge-high { background: var(--high-bg); color: var(--high-fg); border-color: var(--high-bd); }
    .badge-med { background: var(--med-bg); color: var(--med-fg); border-color: var(--med-bd); }
    .badge-low { background: var(--low-bg); color: var(--low-fg); border-color: var(--low-bd); }

    .badge-p0 { background: #261210; color: #ffd9d6; border-color: #4d221e; }
    .badge-p1 { background: #3b2606; color: #ffe7b8; border-color: #6b450b; }
    .badge-p2 { background: #eef1ee; color: #3d4841; border-color: #cbd2cb; }

    .tag-chip {
      display: inline-block;
      font-family: var(--font-mono);
      font-size: 0.71rem;
      padding: 2px 7px;
      border-radius: 4px;
      background: #f0f3ef;
      color: #36453c;
      border: 1px solid #d9e0d7;
    }

    /* Scenario Accordions */
    .sub-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin: 18px 0 10px;
    }

    .sub-heading {
      font-size: 1rem;
      font-weight: 700;
      margin: 0;
      color: var(--ink);
    }

    .scenario-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .scenario-box {
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      background: #fcfcfa;
      overflow: hidden;
    }

    .scenario-summary {
      width: 100%;
      text-align: left;
      background: var(--paper-muted);
      border: none;
      border-bottom: 1px solid transparent;
      border-radius: 0;
      padding: 12px 15px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      cursor: pointer;
    }

    .scenario-summary[aria-expanded="true"] {
      border-bottom-color: var(--border);
      background: #edf4ef;
    }

    .scenario-summary-left {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      flex: 1 1 400px;
    }

    .scenario-id {
      font-family: var(--font-mono);
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--accent-dark);
      background: #ffffff;
      border: 1px solid var(--ok-bd);
      padding: 2px 8px;
      border-radius: 5px;
    }

    .scenario-title-text {
      font-size: 0.94rem;
      font-weight: 700;
      color: var(--ink);
    }

    .scenario-summary-right {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
    }

    .chevron {
      font-family: var(--font-mono);
      font-size: 0.82rem;
      color: var(--ink-muted);
      margin-left: 4px;
    }

    .scenario-body {
      padding: 16px 18px;
      background: var(--paper);
      display: none;
    }

    .scenario-body.open {
      display: block;
    }

    .scenario-meta-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 8px 14px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 10px 14px;
      margin-bottom: 14px;
      font-size: 0.8rem;
    }

    .scenario-meta-grid label {
      display: block;
      font-size: 0.67rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--ink-muted);
      margin-bottom: 2px;
    }

    .scenario-meta-grid .val {
      font-weight: 600;
      color: var(--ink);
      word-break: break-word;
    }

    /* Tables */
    .table-wrap {
      width: 100%;
      overflow-x: auto;
      margin: 10px 0 14px;
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.84rem;
      text-align: left;
    }

    thead th {
      background: #eff2ed;
      color: #29382f;
      font-family: var(--font-mono);
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      padding: 9px 11px;
      border-bottom: 1px solid var(--border-strong);
      white-space: nowrap;
    }

    tbody td {
      padding: 9px 11px;
      border-bottom: 1px solid var(--border);
      vertical-align: top;
    }

    tbody tr:last-child td {
      border-bottom: none;
    }

    tbody tr:nth-child(even) {
      background: #fbfcfa;
    }

    .mono {
      font-family: var(--font-mono);
      font-size: 0.79rem;
    }

    .code-inline {
      font-family: var(--font-mono);
      font-size: 0.78em;
      background: #eff3ef;
      border: 1px solid #d9e1da;
      border-radius: 4px;
      padding: 1px 5px;
      color: #154533;
      white-space: nowrap;
    }

    .err-code {
      font-family: var(--font-mono);
      font-size: 0.78em;
      font-weight: 700;
      background: var(--crit-bg);
      color: var(--crit-fg);
      border: 1px solid var(--crit-bd);
      border-radius: 4px;
      padding: 1px 5px;
      white-space: nowrap;
    }

    /* Editable Fields */
    .edit-input, .edit-textarea, .edit-select {
      width: 100%;
      font-family: var(--font-sans);
      font-size: 0.82rem;
      color: var(--ink);
      background: #fffdf6;
      border: 1px solid #d4b97c;
      border-radius: 5px;
      padding: 5px 8px;
    }

    .edit-textarea {
      min-height: 58px;
      resize: vertical;
      line-height: 1.45;
    }

    .edit-input.mono, .edit-textarea.mono {
      font-family: var(--font-mono);
      font-size: 0.77rem;
    }

    .step-actions {
      display: flex;
      gap: 4px;
      flex-wrap: wrap;
    }

    .step-actions button {
      padding: 3px 7px;
      font-size: 0.73rem;
    }

    /* Candidate Filters */
    .filter-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      margin: 10px 0 12px;
      padding: 10px 12px;
      background: var(--bg);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
    }

    .filter-input {
      flex: 1 1 200px;
      min-width: 180px;
      padding: 5px 10px;
      font-size: 0.82rem;
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      background: var(--paper);
    }

    .filter-select {
      padding: 5px 8px;
      font-size: 0.8rem;
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      background: var(--paper);
    }

    .cat-pills {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      width: 100%;
    }

    .cat-pill {
      padding: 3px 9px;
      font-size: 0.74rem;
      border-radius: 999px;
      border: 1px solid var(--border-strong);
      background: var(--paper);
      color: var(--ink-muted);
    }

    .cat-pill.active {
      background: var(--accent);
      border-color: var(--accent);
      color: #ffffff;
    }

    /* ISO Grid */
    .iso-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 14px;
      margin-top: 12px;
    }

    .iso-card {
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 14px 16px;
      background: var(--bg);
    }

    .iso-card h4 {
      margin: 0 0 6px;
      font-size: 0.96rem;
    }

    .iso-card p {
      margin: 5px 0;
      font-size: 0.83rem;
      color: var(--ink-muted);
    }

    /* Dialog Modal */
    dialog {
      border: 1px solid var(--border-strong);
      border-radius: var(--radius);
      padding: 0;
      max-width: 640px;
      width: calc(100% - 32px);
      box-shadow: var(--shadow-md);
      background: var(--paper);
      color: var(--ink);
    }

    dialog::backdrop {
      background: rgba(16, 25, 20, 0.45);
      backdrop-filter: blur(2px);
    }

    .dialog-head {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .dialog-head h3 {
      margin: 0;
      font-family: var(--font-serif);
      font-size: 1.2rem;
    }

    .dialog-body {
      padding: 18px 20px;
      display: grid;
      gap: 12px;
      max-height: 75vh;
      overflow-y: auto;
    }

    .form-row {
      display: grid;
      gap: 5px;
    }

    .form-row-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .form-row label {
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--ink-muted);
    }

    .form-row input, .form-row select, .form-row textarea {
      width: 100%;
      padding: 7px 10px;
      font-size: 0.86rem;
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      font-family: var(--font-sans);
    }

    .dialog-foot {
      padding: 14px 20px;
      border-top: 1px solid var(--border);
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      background: var(--bg);
    }

    /* Toast */
    .toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 90;
      background: #14261d;
      color: #ffffff;
      padding: 10px 16px;
      border-radius: var(--radius-sm);
      font-size: 0.84rem;
      font-weight: 600;
      box-shadow: var(--shadow-md);
      opacity: 0;
      pointer-events: none;
      transform: translateY(8px);
      transition: opacity 0.18s ease, transform 0.18s ease;
    }

    .toast.show {
      opacity: 1;
      transform: translateY(0);
    }

    .note-list {
      margin: 8px 0 0;
      padding-left: 20px;
      font-size: 0.89rem;
    }

    .note-list li {
      margin-bottom: 7px;
    }

    /* Responsive adjustments */
    @media (max-width: 720px) {
      .doc-header, .section-card, .module-card {
        padding: 18px 16px;
      }
      .form-row-2 {
        grid-template-columns: 1fr;
      }
    }

    /* Print Styles (A4 Clean SQA Report) */
    @media print {
      @page {
        size: A4 portrait;
        margin: 12mm 11mm;
      }

      body {
        background: #ffffff;
        font-size: 11px;
        line-height: 1.42;
      }

      .no-print, .toolbar, .edit-banner, .filter-bar, .step-actions, dialog, .toast {
        display: none !important;
      }

      .page {
        max-width: 100%;
        margin: 0;
        padding: 0;
      }

      .doc-header, .section-card, .module-card, .callout, .jump-bar {
        box-shadow: none;
        break-inside: avoid-page;
      }

      .module-card {
        page-break-before: always;
      }

      .scenario-box {
        break-inside: avoid-page;
      }

      .scenario-body {
        display: block !important;
      }

      .chevron {
        display: none;
      }

      a {
        color: inherit;
        text-decoration: none;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar no-print">
    <div class="toolbar-inner">
      <div class="toolbar-left">
        <span class="brand-pill">FOODFLOW SQA • PETA LANGKAH</span>
        <span id="save-status" class="save-status">Memuat data...</span>
      </div>
      <div class="toolbar-actions">
        <button id="btn-toggle-edit" type="button" title="Aktifkan mode edit langsung untuk mengubah kode error, step, atau scenario">Mode Edit: Nonaktif</button>
        <button id="btn-open-add-sc" type="button" class="btn-primary">+ Tambah Scenario</button>
        <button id="btn-download-html" type="button" title="Unduh file HTML baru berisi seluruh perubahan saat ini">Unduh HTML Terbaru</button>
        <button id="btn-export-json" type="button">Ekspor JSON</button>
        <button id="btn-import-json" type="button">Impor JSON</button>
        <input id="input-import-json" type="file" accept=".json,application/json" style="display:none" />
        <button id="btn-reset-data" type="button" class="btn-danger">Reset Bawaan</button>
        <button id="btn-print" type="button">Cetak / PDF</button>
      </div>
    </div>
    <div id="edit-banner" class="edit-banner" style="display:none">
      <span><strong>Mode Edit Aktif:</strong> Anda dapat mengubah judul, kode error (kolom Expected &amp; Kode Error), langkah user, API, UI, keputusan calon scenario, serta menambah/menghapus step, scenario, atau bug report. Perubahan tersimpan otomatis di browser (localStorage).</span>
      <span>Gunakan <strong>Unduh HTML Terbaru</strong> untuk menyimpan salinan HTML permanen.</span>
    </div>
  </div>

  <main id="app" class="page">
    <noscript>
      <div style="padding:20px;background:#fff;border:1px solid #ccc;border-radius:8px;">
        Dokumen interaktif Peta Langkah FoodFlow memerlukan JavaScript aktif untuk merender data dan Mode Edit.
      </div>
    </noscript>
    <div style="padding:24px;text-align:center;color:#54625a;">Memuat Peta Langkah FoodFlow...</div>
  </main>

  <!-- Add Scenario Modal -->
  <dialog id="add-scenario-dialog">
    <form id="add-scenario-form" method="dialog">
      <div class="dialog-head">
        <h3>Tambah Test Scenario Baru</h3>
        <button type="button" id="btn-close-dialog" class="btn-sm">Tutup</button>
      </div>
      <div class="dialog-body">
        <div class="form-row-2">
          <div class="form-row">
            <label for="new-sc-module">Modul Target</label>
            <select id="new-sc-module" required></select>
          </div>
          <div class="form-row">
            <label for="new-sc-id">ID Scenario</label>
            <input id="new-sc-id" type="text" required placeholder="Contoh: SC-AUTH-03" />
          </div>
        </div>
        <div class="form-row">
          <label for="new-sc-title">Judul Scenario</label>
          <input id="new-sc-title" type="text" required placeholder="Deskripsikan skenario pengujian..." />
        </div>
        <div class="form-row-2">
          <div class="form-row">
            <label for="new-sc-priority">Prioritas</label>
            <select id="new-sc-priority">
              <option value="P0">P0 (Blocker)</option>
              <option value="P1" selected>P1 (High)</option>
              <option value="P2">P2 (Medium)</option>
            </select>
          </div>
          <div class="form-row">
            <label for="new-sc-risk">Risiko</label>
            <select id="new-sc-risk">
              <option value="critical">critical</option>
              <option value="high" selected>high</option>
              <option value="medium">medium</option>
              <option value="low">low</option>
            </select>
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-row">
            <label for="new-sc-tipe">Tipe</label>
            <input id="new-sc-tipe" type="text" value="happy-path" />
          </div>
          <div class="form-row">
            <label for="new-sc-peran">Peran / Role</label>
            <input id="new-sc-peran" type="text" value="Admin" />
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-row">
            <label for="new-sc-lapis">Lapis</label>
            <input id="new-sc-lapis" type="text" value="E2E" />
          </div>
          <div class="form-row">
            <label for="new-sc-sumber">Sumber Acuan</label>
            <input id="new-sc-sumber" type="text" value="Input Manual SQA" />
          </div>
        </div>
        <div class="form-row">
          <label for="new-sc-tags">Tags (pisahkan dengan koma)</label>
          <input id="new-sc-tags" type="text" value="web, validation" />
        </div>
        <div class="form-row">
          <label for="new-sc-step1">Langkah 1 (User Action)</label>
          <input id="new-sc-step1" type="text" placeholder="Contoh: Isi form dengan data tidak valid lalu submit" required />
        </div>
        <div class="form-row-2">
          <div class="form-row">
            <label for="new-sc-api1">API / Endpoint Langkah 1</label>
            <input id="new-sc-api1" type="text" placeholder="POST /..." />
          </div>
          <div class="form-row">
            <label for="new-sc-ui1">UI Langkah 1</label>
            <input id="new-sc-ui1" type="text" placeholder="Halaman terkait" />
          </div>
        </div>
        <div class="form-row">
          <label for="new-sc-exp1">Expected Result &amp; Kode Error</label>
          <textarea id="new-sc-exp1" rows="2" placeholder="Contoh: HTTP 422; pesan error validasi tampil..." required></textarea>
        </div>
      </div>
      <div class="dialog-foot">
        <button type="button" id="btn-cancel-dialog">Batal</button>
        <button type="submit" class="btn-primary">Simpan Scenario</button>
      </div>
    </form>
  </dialog>

  <div id="toast" class="toast no-print" role="status" aria-live="polite"></div>

  <script id="peta-data" type="application/json">${safeEmbeddedJson}</script>

  <script>
    (function () {
      'use strict';

      const embeddedRaw = JSON.parse(document.getElementById('peta-data').textContent);
      const STORAGE_KEY = 'foodflow_peta_draft_' + String(embeddedRaw.meta.builtAt || 'default').replace(/[^a-zA-Z0-9]/g, '_');

      let state = loadInitialState();
      let editMode = false;
      let hasLocalDraft = checkHasLocalDraft();
      const openScenarioIds = new Set();
      const moduleFilters = new Map();

      function deepClone(obj) {
        return JSON.parse(JSON.stringify(obj));
      }

      function checkHasLocalDraft() {
        try {
          const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
          return Boolean(saved && saved.embeddedBuiltAt === embeddedRaw.meta.builtAt && saved.data);
        } catch {
          return false;
        }
      }

      function loadInitialState() {
        try {
          const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
          if (saved && saved.embeddedBuiltAt === embeddedRaw.meta.builtAt && saved.data) {
            return saved.data;
          }
        } catch {
          // Ignore corrupted draft
        }
        return deepClone(embeddedRaw);
      }

      function saveDraft() {
        try {
          localStorage.setItem(STORAGE_KEY, JSON.stringify({
            embeddedBuiltAt: embeddedRaw.meta.builtAt,
            updatedAt: new Date().toISOString(),
            data: state
          }));
          hasLocalDraft = true;
          updateToolbarStatus();
        } catch (err) {
          showToast('Gagal menyimpan ke localStorage: ' + err.message);
        }
      }

      function showToast(msg) {
        const el = document.getElementById('toast');
        el.textContent = msg;
        el.classList.add('show');
        clearTimeout(showToast._timer);
        showToast._timer = setTimeout(() => el.classList.remove('show'), 2600);
      }

      function escHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function formatRichText(text) {
        const safe = escHtml(text);
        return safe.replace(
          /\\b(?:HTTP\\s*\\d{3}|400|401|403|404|405|409|419|422|429|500|ERR_[A-Z0-9_]+|BUG-FF-\\d+)\\b|(?:GET|POST|PUT|PATCH|DELETE)\\s+\\/[\\w\\-/{}.:?=&]+|(^|[\\s(;])(\\/(?:api|admin|gudang|produksi|owner)[\\w\\-/{}.]*)/g,
          function (match, p1, p2) {
            if (p2) {
              return p1 + '<span class="code-inline">' + p2 + '</span>';
            }
            if (/^(?:GET|POST|PUT|PATCH|DELETE)/.test(match)) {
              return '<span class="code-inline">' + match + '</span>';
            }
            return '<span class="err-code">' + match + '</span>';
          }
        );
      }

      function riskBadgeClass(risk) {
        const r = String(risk || '').toLowerCase();
        if (r === 'critical') return 'badge-crit';
        if (r === 'high') return 'badge-high';
        if (r === 'medium') return 'badge-med';
        return 'badge-low';
      }

      function priorityBadgeClass(p) {
        const pr = String(p || '').toUpperCase();
        if (pr === 'P0') return 'badge-p0';
        if (pr === 'P1') return 'badge-p1';
        return 'badge-p2';
      }

      function decisionBadge(dec) {
        if (dec === 'selected') return '<span class="badge badge-ok">selected</span>';
        if (dec === 'deferred') return '<span class="badge badge-warn">deferred</span>';
        return '<span class="badge badge-med">needs-clarification</span>';
      }

      function computeSummary(data) {
        let totalAlur = 0;
        let totalScenarios = 0;
        let totalSteps = 0;
        let totalCandidates = 0;
        let selCand = 0;
        let defCand = 0;
        let clarCand = 0;
        let p0 = 0, p1 = 0, p2 = 0;
        let crit = 0, high = 0, med = 0, low = 0;

        for (const mod of data.modules) {
          totalAlur += Number(mod.alurUsulan || 0);
          totalScenarios += mod.selectedScenarios.length;
          for (const sc of mod.selectedScenarios) {
            totalSteps += (sc.petaLangkah || []).length;
            if (sc.priority === 'P0') p0++;
            else if (sc.priority === 'P1') p1++;
            else p2++;

            if (sc.risk === 'critical') crit++;
            else if (sc.risk === 'high') high++;
            else if (sc.risk === 'medium') med++;
            else low++;
          }
          totalCandidates += mod.candidates.length;
          for (const c of mod.candidates) {
            if (c.decision === 'selected') selCand++;
            else if (c.decision === 'deferred') defCand++;
            else clarCand++;
          }
        }

        return {
          moduleCount: data.modules.length,
          totalAlur,
          totalScenarios,
          totalSteps,
          totalCandidates,
          selCand,
          defCand,
          clarCand,
          p0, p1, p2,
          crit, high, med, low,
          intermoduleCount: (data.intermoduleLinks || []).length,
          bugCount: (data.bugReports || []).length
        };
      }

      function computeModuleMetrics(mod) {
        const scenarios = mod.selectedScenarios || [];
        const candidates = mod.candidates || [];
        let steps = 0;
        let p0 = 0, p1 = 0, p2 = 0;
        for (const sc of scenarios) {
          steps += (sc.petaLangkah || []).length;
          if (sc.priority === 'P0') p0++;
          else if (sc.priority === 'P1') p1++;
          else p2++;
        }
        return {
          scCount: scenarios.length,
          steps,
          candCount: candidates.length,
          p0, p1, p2
        };
      }

      function getFilter(modId) {
        if (!moduleFilters.has(modId)) {
          moduleFilters.set(modId, { q: '', cat: 'all', priority: 'all', decision: 'all' });
        }
        return moduleFilters.get(modId);
      }

      function updateToolbarStatus() {
        const summary = computeSummary(state);
        const statusEl = document.getElementById('save-status');
        statusEl.textContent = (hasLocalDraft ? 'Draft tersimpan (lokal)' : 'Bawaan dokumen') +
          ' • ' + summary.moduleCount + ' modul • ' + summary.totalScenarios + ' scenario • ' + summary.totalSteps + ' langkah';
        statusEl.classList.toggle('dirty', hasLocalDraft);

        const btnEdit = document.getElementById('btn-toggle-edit');
        btnEdit.textContent = editMode ? 'Mode Edit: AKTIF (Selesai)' : 'Mode Edit: Nonaktif';
        btnEdit.classList.toggle('btn-edit-active', editMode);
        document.getElementById('edit-banner').style.display = editMode ? 'flex' : 'none';
      }

      function updateMetricsOnly() {
        const s = computeSummary(state);
        const setTxt = (id, txt) => {
          const el = document.getElementById(id);
          if (el) el.textContent = txt;
        };
        setTxt('kpi-modules', s.moduleCount + ' / ' + s.moduleCount);
        setTxt('kpi-alur', String(s.totalAlur));
        setTxt('kpi-scenarios', String(s.totalScenarios));
        setTxt('kpi-scenarios-sub', 'P0: ' + s.p0 + ' • P1: ' + s.p1 + ' • P2: ' + s.p2);
        setTxt('kpi-steps', String(s.totalSteps));
        setTxt('kpi-candidates', String(s.totalCandidates));
        setTxt('kpi-candidates-sub', 'sel ' + s.selCand + ' • def ' + s.defCand + ' • klar ' + s.clarCand);
        setTxt('kpi-links', String(s.intermoduleCount));
        setTxt('kpi-bugs', String(s.bugCount));
        setTxt('kpi-risk-sub', 'Crit ' + s.crit + ' • High ' + s.high + ' • Med ' + s.med + ' • Low ' + s.low);

        state.modules.forEach((mod) => {
          const mm = computeModuleMetrics(mod);
          setTxt('jump-count-' + mod.id, mm.scCount + '/' + mm.steps);
          setTxt('mod-m-sc-' + mod.id, String(mm.scCount));
          setTxt('mod-m-steps-' + mod.id, String(mm.steps));
          setTxt('mod-m-cand-' + mod.id, String(mm.candCount));
          setTxt('mod-m-prio-' + mod.id, mm.p0 + ' / ' + mm.p1 + ' / ' + mm.p2);
        });

        updateToolbarStatus();
      }

      function renderHeaderAndSummary(summary) {
        const m = state.meta;
        return \`
          <header class="doc-header">
            <div class="eyebrow">\${escHtml(m.eyebrow)}</div>
            <h1 class="doc-title">\${escHtml(m.title)}</h1>
            <p class="doc-subtitle">\${escHtml(m.subtitle)}</p>
            <div class="meta-strip">
              <div class="meta-item"><strong>Dibuat / Baseline</strong><span>\${escHtml(m.builtAt)}</span></div>
              <div class="meta-item"><strong>Generator</strong><span>\${escHtml(m.generator)}</span></div>
              <div class="meta-item"><strong>Branch / Baseline</strong><span>\${escHtml(m.baseline)}</span></div>
              <div class="meta-item"><strong>Sumber Terkonsolidasi</strong><span>\${escHtml(m.parserInfo)}</span></div>
            </div>
          </header>

          <section class="callout">
            <h2 class="callout-title">\${escHtml(state.callout.title)}</h2>
            \${state.callout.paragraphs.map((p) => \`<p>\${escHtml(p)}</p>\`).join('')}
          </section>

          <section class="section-card" id="angka-posisi">
            <div class="section-kicker">Ringkasan Eksekutif</div>
            <h2 class="section-heading">Angka Posisi</h2>
            <div class="kpi-grid">
              <div class="kpi-box">
                <div class="kpi-label">Modul Diuji</div>
                <div id="kpi-modules" class="kpi-value">\${summary.moduleCount} / \${summary.moduleCount}</div>
                <div class="kpi-sub">100% modul terpetakan</div>
              </div>
              <div class="kpi-box">
                <div class="kpi-label">Alur Usulan</div>
                <div id="kpi-alur" class="kpi-value">\${summary.totalAlur}</div>
                <div class="kpi-sub">UseCase + Routes</div>
              </div>
              <div class="kpi-box">
                <div class="kpi-label">Test Scenario Terpilih</div>
                <div id="kpi-scenarios" class="kpi-value">\${summary.totalScenarios}</div>
                <div id="kpi-scenarios-sub" class="kpi-sub">P0: \${summary.p0} • P1: \${summary.p1} • P2: \${summary.p2}</div>
              </div>
              <div class="kpi-box">
                <div class="kpi-label">Total Test Step</div>
                <div id="kpi-steps" class="kpi-value">\${summary.totalSteps}</div>
                <div class="kpi-sub">Langkah E2E/API/DB</div>
              </div>
              <div class="kpi-box">
                <div class="kpi-label">Calon Scenario</div>
                <div id="kpi-candidates" class="kpi-value">\${summary.totalCandidates}</div>
                <div id="kpi-candidates-sub" class="kpi-sub">sel \${summary.selCand} • def \${summary.defCand} • klar \${summary.clarCand}</div>
              </div>
              <div class="kpi-box">
                <div class="kpi-label">Lintas Modul &amp; Defect</div>
                <div class="kpi-value"><span id="kpi-links">\${summary.intermoduleCount}</span> / <span id="kpi-bugs">\${summary.bugCount}</span></div>
                <div id="kpi-risk-sub" class="kpi-sub">Crit \${summary.crit} • High \${summary.high} • Med \${summary.med} • Low \${summary.low}</div>
              </div>
            </div>
          </section>

          <nav class="jump-bar no-print" aria-label="Navigasi Cepat Modul">
            <div class="jump-title">
              <div>
                <div class="section-kicker">Navigasi Cepat</div>
                <strong>14 Modul FoodFlow (Scenario / Langkah) &amp; Bagian Penutup</strong>
              </div>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="btn-sm" data-action="expand-all-global">Buka Semua Scenario</button>
                <button type="button" class="btn-sm" data-action="collapse-all-global">Tutup Semua Scenario</button>
              </div>
            </div>
            <div class="jump-pills">
              \${state.modules.map((mod, idx) => {
                const mm = computeModuleMetrics(mod);
                return \`<a class="jump-pill" href="#mod-\${escHtml(mod.id)}">\${idx + 1}. \${escHtml(mod.name)} <span id="jump-count-\${escHtml(mod.id)}" class="count">\${mm.scCount}/\${mm.steps}</span></a>\`;
              }).join('')}
              <a class="jump-pill" href="#keterkaitan">Keterkaitan Antarmodul</a>
              <a class="jump-pill" href="#out-of-scope">Out-of-Scope</a>
              <a class="jump-pill" href="#bug-report">Bug Report</a>
              <a class="jump-pill" href="#tahapan-iso">Tahapan &amp; ISO 25010</a>
              <a class="jump-pill" href="#dokumen-acuan">Dokumen Acuan</a>
            </div>
          </nav>
        \`;
      }

      function renderScenarioCard(modIdx, sc, scIdx) {
        const isOpen = openScenarioIds.has(sc.id);
        const bodyId = 'sc-body-' + escHtml(sc.id);
        const stepCount = (sc.petaLangkah || []).length;

        const metaFields = [
          { key: 'tipe', label: 'Tipe' },
          { key: 'peran', label: 'Peran' },
          { key: 'lapis', label: 'Lapis' },
          { key: 'sesi', label: 'Sesi' },
          { key: 'status', label: 'Status' },
          { key: 'sumber', label: 'Sumber' }
        ];

        const prasyaratRows = (sc.prasyaratTeknis || []).map((pr, pIdx) => \`
          <tr>
            <td class="mono">\${editMode
              ? \`<input class="edit-input mono" data-bind="prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}" data-row="\${pIdx}" data-field="step" value="\${escHtml(pr.step)}" />\`
              : escHtml(pr.step)
            }</td>
            <td>\${editMode
              ? \`<textarea class="edit-textarea" data-bind="prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}" data-row="\${pIdx}" data-field="persiapan">\${escHtml(pr.persiapan)}</textarea>\`
              : escHtml(pr.persiapan)
            }</td>
            <td class="mono">\${editMode
              ? \`<input class="edit-input mono" data-bind="prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}" data-row="\${pIdx}" data-field="api" value="\${escHtml(pr.api)}" />\`
              : formatRichText(pr.api)
            }</td>
            <td>\${editMode
              ? \`<textarea class="edit-textarea" data-bind="prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}" data-row="\${pIdx}" data-field="expected">\${escHtml(pr.expected)}</textarea>\`
              : formatRichText(pr.expected)
            }</td>
            \${editMode ? \`<td class="step-actions"><button type="button" class="btn-danger btn-sm" data-action="del-prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}" data-row="\${pIdx}">×</button></td>\` : ''}
          </tr>
        \`).join('');

        const stepRows = (sc.petaLangkah || []).map((st, stIdx) => \`
          <tr>
            <td class="mono" style="width:42px;font-weight:700;">\${st.no}</td>
            <td>\${editMode
              ? \`<textarea class="edit-textarea" data-bind="step" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" data-field="langkah">\${escHtml(st.langkah)}</textarea>\`
              : formatRichText(st.langkah)
            }</td>
            <td class="mono">\${editMode
              ? \`<textarea class="edit-textarea mono" data-bind="step" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" data-field="api">\${escHtml(st.api)}</textarea>\`
              : formatRichText(st.api)
            }</td>
            <td>\${editMode
              ? \`<textarea class="edit-textarea" data-bind="step" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" data-field="ui">\${escHtml(st.ui)}</textarea>\`
              : escHtml(st.ui)
            }</td>
            <td>\${editMode
              ? \`<textarea class="edit-textarea" data-bind="step" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" data-field="expected" placeholder="Expected result &amp; kode error HTTP...">\${escHtml(st.expected)}</textarea>\`
              : formatRichText(st.expected)
            }</td>
            \${editMode ? \`
              <td class="step-actions" style="width:110px;">
                <button type="button" data-action="move-step-up" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" title="Geser naik" \${stIdx === 0 ? 'disabled' : ''}>↑</button>
                <button type="button" data-action="move-step-down" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" title="Geser turun" \${stIdx === sc.petaLangkah.length - 1 ? 'disabled' : ''}>↓</button>
                <button type="button" class="btn-danger" data-action="del-step" data-mod="\${modIdx}" data-sc="\${scIdx}" data-step="\${stIdx}" title="Hapus langkah">×</button>
              </td>
            \` : ''}
          </tr>
        \`).join('');

        return \`
          <article class="scenario-box" id="sc-\${escHtml(sc.id)}">
            <button type="button" class="scenario-summary" data-action="toggle-sc" data-sc-id="\${escHtml(sc.id)}" aria-expanded="\${isOpen ? 'true' : 'false'}" aria-controls="\${bodyId}">
              <div class="scenario-summary-left">
                <span class="scenario-id">\${escHtml(sc.id)}</span>
                <span class="scenario-title-text">\${escHtml(sc.title)}</span>
              </div>
              <div class="scenario-summary-right">
                <span class="badge \${priorityBadgeClass(sc.priority)}">\${escHtml(sc.priority)}</span>
                <span class="badge \${riskBadgeClass(sc.risk)}">\${escHtml(sc.risk)}</span>
                <span class="badge badge-low">\${stepCount} langkah</span>
                <span class="chevron">\${isOpen ? '▾ Tutup' : '▸ Buka'}</span>
              </div>
            </button>

            <div id="\${bodyId}" class="scenario-body \${isOpen ? 'open' : ''}">
              \${editMode ? \`
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:12px;padding:10px 12px;background:#fff8eb;border:1px solid #f0cf88;border-radius:6px;">
                  <div style="flex:2 1 280px;">
                    <label style="display:block;font-size:0.7rem;font-weight:700;color:#6b4300;">Judul Scenario</label>
                    <input class="edit-input" data-bind="sc-meta" data-mod="\${modIdx}" data-sc="\${scIdx}" data-field="title" value="\${escHtml(sc.title)}" />
                  </div>
                  <div style="flex:0 1 110px;">
                    <label style="display:block;font-size:0.7rem;font-weight:700;color:#6b4300;">Prioritas</label>
                    <select class="edit-select" data-bind="sc-meta" data-mod="\${modIdx}" data-sc="\${scIdx}" data-field="priority">
                      <option value="P0" \${sc.priority === 'P0' ? 'selected' : ''}>P0</option>
                      <option value="P1" \${sc.priority === 'P1' ? 'selected' : ''}>P1</option>
                      <option value="P2" \${sc.priority === 'P2' ? 'selected' : ''}>P2</option>
                    </select>
                  </div>
                  <div style="flex:0 1 120px;">
                    <label style="display:block;font-size:0.7rem;font-weight:700;color:#6b4300;">Risiko</label>
                    <select class="edit-select" data-bind="sc-meta" data-mod="\${modIdx}" data-sc="\${scIdx}" data-field="risk">
                      <option value="critical" \${sc.risk === 'critical' ? 'selected' : ''}>critical</option>
                      <option value="high" \${sc.risk === 'high' ? 'selected' : ''}>high</option>
                      <option value="medium" \${sc.risk === 'medium' ? 'selected' : ''}>medium</option>
                      <option value="low" \${sc.risk === 'low' ? 'selected' : ''}>low</option>
                    </select>
                  </div>
                  <button type="button" class="btn-danger btn-sm" data-action="del-sc" data-mod="\${modIdx}" data-sc="\${scIdx}">Hapus Scenario</button>
                </div>
              \` : ''}

              <div class="scenario-meta-grid">
                \${metaFields.map((mf) => \`
                  <div>
                    <label>\${mf.label}</label>
                    \${editMode
                      ? \`<input class="edit-input" data-bind="sc-meta" data-mod="\${modIdx}" data-sc="\${scIdx}" data-field="\${mf.key}" value="\${escHtml(sc[mf.key] || '')}" />\`
                      : \`<div class="val">\${escHtml(sc[mf.key] || '-')}</div>\`
                    }
                  </div>
                \`).join('')}
              </div>

              <div style="margin-bottom:10px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                <span class="mono" style="color:var(--ink-muted);">Tags:</span>
                \${editMode
                  ? \`<input class="edit-input mono" style="max-width:380px;" data-bind="sc-tags" data-mod="\${modIdx}" data-sc="\${scIdx}" value="\${escHtml((sc.tags || []).join(', '))}" />\`
                  : (sc.tags || []).map((t) => \`<span class="tag-chip">\${escHtml(t)}</span>\`).join('')
                }
              </div>

              \${(sc.prasyaratTeknis && sc.prasyaratTeknis.length > 0) || editMode ? \`
                <div style="margin:12px 0 6px;display:flex;justify-content:space-between;align-items:center;">
                  <strong class="mono" style="font-size:0.76rem;text-transform:uppercase;color:var(--ink-muted);">Prasyarat Teknis / Pre-Condition</strong>
                  \${editMode ? \`<button type="button" class="btn-sm" data-action="add-prasyarat" data-mod="\${modIdx}" data-sc="\${scIdx}">+ Tambah Prasyarat</button>\` : ''}
                </div>
                \${(sc.prasyaratTeknis && sc.prasyaratTeknis.length > 0) ? \`
                  <div class="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Step</th>
                          <th>Persiapan</th>
                          <th>API / Perintah</th>
                          <th>Expected</th>
                          \${editMode ? '<th>Aksi</th>' : ''}
                        </tr>
                      </thead>
                      <tbody>\${prasyaratRows}</tbody>
                    </table>
                  </div>
                \` : ''}
              \` : ''}

              <div style="margin:12px 0 6px;display:flex;justify-content:space-between;align-items:center;">
                <strong class="mono" style="font-size:0.76rem;text-transform:uppercase;color:var(--accent-dark);">Peta Langkah &amp; Kode Error</strong>
                \${editMode ? \`<button type="button" class="btn-primary btn-sm" data-action="add-step" data-mod="\${modIdx}" data-sc="\${scIdx}">+ Tambah Langkah</button>\` : ''}
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Langkah User</th>
                      <th>API / Route</th>
                      <th>UI / Elemen</th>
                      <th>Expected Result &amp; Kode Error</th>
                      \${editMode ? '<th>Aksi</th>' : ''}
                    </tr>
                  </thead>
                  <tbody>\${stepRows}</tbody>
                </table>
              </div>

              <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:0.8rem;">
                <strong style="color:var(--ink-muted);">Calon Scenario Terkait:</strong>
                \${editMode
                  ? \`<input class="edit-input mono" style="max-width:420px;" data-bind="sc-cands" data-mod="\${modIdx}" data-sc="\${scIdx}" value="\${escHtml((sc.calonDicakup || []).join(', '))}" />\`
                  : ((sc.calonDicakup || []).length
                      ? sc.calonDicakup.map((cid) => \`<span class="tag-chip">\${escHtml(cid)}</span>\`).join('')
                      : '<span style="color:var(--ink-muted);">—</span>')
                }
              </div>
            </div>
          </article>
        \`;
      }

      function renderCandidatesTable(mod, modIdx) {
        const f = getFilter(mod.id);
        const allCats = Array.from(new Set(mod.candidates.flatMap((c) => c.categories || [])));

        const filtered = mod.candidates
          .map((c, origIdx) => ({ c, origIdx }))
          .filter(({ c }) => {
            if (f.cat !== 'all' && !(c.categories || []).includes(f.cat)) return false;
            if (f.priority !== 'all' && c.priority !== f.priority) return false;
            if (f.decision !== 'all' && c.decision !== f.decision) return false;
            if (f.q) {
              const hay = (c.id + ' ' + c.title + ' ' + (c.categories || []).join(' ')).toLowerCase();
              if (!hay.includes(f.q.toLowerCase())) return false;
            }
            return true;
          });

        return \`
          <div class="sub-bar">
            <h3 class="sub-heading">Semua Calon Scenario Fitur Ini (\${filtered.length} / \${mod.candidates.length})</h3>
            \${editMode ? \`<button type="button" class="btn-sm btn-primary" data-action="add-cand" data-mod="\${modIdx}">+ Tambah Calon Scenario</button>\` : ''}
          </div>

          <div class="filter-bar no-print">
            <input type="search" class="filter-input" placeholder="Cari ID atau judul calon scenario..." value="\${escHtml(f.q)}" data-filter-q="\${escHtml(mod.id)}" />
            <select class="filter-select" data-filter-prio="\${escHtml(mod.id)}">
              <option value="all" \${f.priority === 'all' ? 'selected' : ''}>Semua Prioritas</option>
              <option value="P0" \${f.priority === 'P0' ? 'selected' : ''}>P0</option>
              <option value="P1" \${f.priority === 'P1' ? 'selected' : ''}>P1</option>
              <option value="P2" \${f.priority === 'P2' ? 'selected' : ''}>P2</option>
            </select>
            <select class="filter-select" data-filter-dec="\${escHtml(mod.id)}">
              <option value="all" \${f.decision === 'all' ? 'selected' : ''}>Semua Keputusan</option>
              <option value="selected" \${f.decision === 'selected' ? 'selected' : ''}>selected</option>
              <option value="deferred" \${f.decision === 'deferred' ? 'selected' : ''}>deferred</option>
              <option value="needs-clarification" \${f.decision === 'needs-clarification' ? 'selected' : ''}>needs-clarification</option>
            </select>
            \${allCats.length ? \`
              <div class="cat-pills">
                <button type="button" class="cat-pill \${f.cat === 'all' ? 'active' : ''}" data-filter-cat="\${escHtml(mod.id)}" data-cat="all">Semua Kategori</button>
                \${allCats.map((cat) => \`
                  <button type="button" class="cat-pill \${f.cat === cat ? 'active' : ''}" data-filter-cat="\${escHtml(mod.id)}" data-cat="\${escHtml(cat)}">\${escHtml(cat)}</button>
                \`).join('')}
              </div>
            \` : ''}
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Calon Scenario</th>
                  <th>Kategori</th>
                  <th>Risiko</th>
                  <th>Prioritas</th>
                  <th>Keputusan</th>
                  \${editMode ? '<th>Aksi</th>' : ''}
                </tr>
              </thead>
              <tbody>
                \${filtered.length === 0 ? \`<tr><td colspan="\${editMode ? 7 : 6}" style="text-align:center;color:var(--ink-muted);">Tidak ada calon scenario sesuai filter.</td></tr>\` :
                  filtered.map(({ c, origIdx }) => \`
                    <tr>
                      <td class="mono" style="white-space:nowrap;">\${escHtml(c.id)}</td>
                      <td>\${editMode
                        ? \`<input class="edit-input" data-bind="cand" data-mod="\${modIdx}" data-cand="\${origIdx}" data-field="title" value="\${escHtml(c.title)}" />\`
                        : escHtml(c.title)
                      }</td>
                      <td>\${(c.categories || []).map((ct) => \`<span class="tag-chip">\${escHtml(ct)}</span>\`).join(' ')}</td>
                      <td>\${editMode
                        ? \`<select class="edit-select" data-bind="cand" data-mod="\${modIdx}" data-cand="\${origIdx}" data-field="risk">
                            <option value="critical" \${c.risk === 'critical' ? 'selected' : ''}>critical</option>
                            <option value="high" \${c.risk === 'high' ? 'selected' : ''}>high</option>
                            <option value="medium" \${c.risk === 'medium' ? 'selected' : ''}>medium</option>
                            <option value="low" \${c.risk === 'low' ? 'selected' : ''}>low</option>
                           </select>\`
                        : \`<span class="badge \${riskBadgeClass(c.risk)}">\${escHtml(c.risk)}</span>\`
                      }</td>
                      <td>\${editMode
                        ? \`<select class="edit-select" data-bind="cand" data-mod="\${modIdx}" data-cand="\${origIdx}" data-field="priority">
                            <option value="P0" \${c.priority === 'P0' ? 'selected' : ''}>P0</option>
                            <option value="P1" \${c.priority === 'P1' ? 'selected' : ''}>P1</option>
                            <option value="P2" \${c.priority === 'P2' ? 'selected' : ''}>P2</option>
                           </select>\`
                        : \`<span class="badge \${priorityBadgeClass(c.priority)}">\${escHtml(c.priority)}</span>\`
                      }</td>
                      <td>\${editMode
                        ? \`<select class="edit-select" data-bind="cand" data-mod="\${modIdx}" data-cand="\${origIdx}" data-field="decision">
                            <option value="selected" \${c.decision === 'selected' ? 'selected' : ''}>selected</option>
                            <option value="deferred" \${c.decision === 'deferred' ? 'selected' : ''}>deferred</option>
                            <option value="needs-clarification" \${c.decision === 'needs-clarification' ? 'selected' : ''}>needs-clarification</option>
                           </select>\`
                        : decisionBadge(c.decision)
                      }</td>
                      \${editMode ? \`<td><button type="button" class="btn-danger btn-sm" data-action="del-cand" data-mod="\${modIdx}" data-cand="\${origIdx}">×</button></td>\` : ''}
                    </tr>
                  \`).join('')}
              </tbody>
            </table>
          </div>
        \`;
      }

      function renderModule(mod, modIdx) {
        const mm = computeModuleMetrics(mod);
        return \`
          <section class="module-card" id="mod-\${escHtml(mod.id)}">
            <div class="module-header">
              <div>
                <div class="section-kicker">Modul \${modIdx + 1} dari \${state.modules.length}</div>
                <h2 class="module-title">\${escHtml(mod.name)}</h2>
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                <span class="badge badge-ok">\${escHtml(mod.docStatus)}</span>
                <span class="badge badge-med">scope: \${escHtml(mod.scope)}</span>
              </div>
            </div>

            <div class="module-metrics">
              <div class="metric-cell"><span>Test Scenario Terpilih</span><strong id="mod-m-sc-\${escHtml(mod.id)}">\${mm.scCount}</strong></div>
              <div class="metric-cell"><span>Alur Usulan</span><strong>\${mod.alurUsulan}</strong></div>
              <div class="metric-cell"><span>Status Dokumen</span><strong style="font-size:0.86rem;">\${escHtml(mod.docStatus)}</strong></div>
              <div class="metric-cell"><span>Total Test Step</span><strong id="mod-m-steps-\${escHtml(mod.id)}">\${mm.steps}</strong></div>
              <div class="metric-cell"><span>Calon Scenario</span><strong id="mod-m-cand-\${escHtml(mod.id)}">\${mm.candCount}</strong></div>
              <div class="metric-cell"><span>P0 / P1 / P2</span><strong id="mod-m-prio-\${escHtml(mod.id)}">\${mm.p0} / \${mm.p1} / \${mm.p2}</strong></div>
            </div>

            <p class="module-desc">\${escHtml(mod.description)}</p>

            <div class="sub-bar">
              <h3 class="sub-heading">Daftar Test Scenario &amp; Peta Langkah</h3>
              <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="btn-sm" data-action="expand-mod" data-mod="\${modIdx}">Buka Semua</button>
                <button type="button" class="btn-sm" data-action="collapse-mod" data-mod="\${modIdx}">Tutup Semua</button>
                \${editMode ? \`<button type="button" class="btn-primary btn-sm" data-action="open-add-sc-mod" data-mod-id="\${escHtml(mod.id)}">+ Scenario di Modul Ini</button>\` : ''}
              </div>
            </div>

            <div class="scenario-list">
              \${mod.selectedScenarios.map((sc, scIdx) => renderScenarioCard(modIdx, sc, scIdx)).join('')}
            </div>

            \${renderCandidatesTable(mod, modIdx)}
          </section>
        \`;
      }

      function renderFooterSections() {
        return \`
          <section class="section-card" id="keterkaitan">
            <div class="section-kicker">Integrasi Lintas Modul</div>
            <h2 class="section-heading">Keterkaitan Antarmodul (\${state.intermoduleLinks.length} Alur)</h2>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Scenario</th>
                    <th>Calon Terkait</th>
                    <th>Alur Lintas Modul</th>
                    <th>Ringkasan Skenario</th>
                  </tr>
                </thead>
                <tbody>
                  \${state.intermoduleLinks.map((lk) => \`
                    <tr>
                      <td class="mono"><a href="#sc-\${escHtml(lk.sc)}" data-jump-sc="\${escHtml(lk.sc)}" style="color:var(--accent-dark);font-weight:700;">\${escHtml(lk.sc)}</a></td>
                      <td class="mono">\${escHtml(lk.cand)}</td>
                      <td style="font-weight:600;">\${escHtml(lk.flow)}</td>
                      <td>\${escHtml(lk.title)}</td>
                    </tr>
                  \`).join('')}
                </tbody>
              </table>
            </div>
          </section>

          <section class="section-card" id="out-of-scope">
            <div class="section-kicker">Batasan Pengujian</div>
            <h2 class="section-heading">Cakupan &amp; Out-of-Scope (\${state.outOfScope.length} Area)</h2>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Area / Fitur</th>
                    <th>Sumber Keputusan</th>
                    <th>Alasan Out-of-Scope</th>
                  </tr>
                </thead>
                <tbody>
                  \${state.outOfScope.map((o) => \`
                    <tr>
                      <td style="font-weight:600;">\${escHtml(o.area)}</td>
                      <td class="mono">\${escHtml(o.source)}</td>
                      <td>\${escHtml(o.reason)}</td>
                    </tr>
                  \`).join('')}
                </tbody>
              </table>
            </div>
          </section>

          <section class="section-card" id="bug-report">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
              <div>
                <div class="section-kicker">Pelacakan Defect</div>
                <h2 class="section-heading" style="margin-bottom:0;">Rekap Defect &amp; Audit Teknis (\${state.bugReports.length})</h2>
              </div>
              \${editMode ? '<button type="button" class="btn-primary btn-sm no-print" data-action="add-bug">+ Tambah Bug Report</button>' : ''}
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>ID Bug</th>
                    <th>Temuan / Judul</th>
                    <th>Severity</th>
                    <th>Status</th>
                    <th>PIC</th>
                    <th>Solusi / Resolusi</th>
                    \${editMode ? '<th>Aksi</th>' : ''}
                  </tr>
                </thead>
                <tbody>
                  \${state.bugReports.map((b, bIdx) => \`
                    <tr>
                      <td class="mono" style="white-space:nowrap;font-weight:700;">\${escHtml(b.id)}</td>
                      <td>\${editMode
                        ? \`<textarea class="edit-textarea" data-bind="bug" data-bug="\${bIdx}" data-field="title">\${escHtml(b.title)}</textarea>\`
                        : escHtml(b.title)
                      }</td>
                      <td>\${editMode
                        ? \`<select class="edit-select" data-bind="bug" data-bug="\${bIdx}" data-field="severity">
                            <option value="Critical" \${b.severity === 'Critical' ? 'selected' : ''}>Critical</option>
                            <option value="High" \${b.severity === 'High' ? 'selected' : ''}>High</option>
                            <option value="Medium" \${b.severity === 'Medium' ? 'selected' : ''}>Medium</option>
                            <option value="Low" \${b.severity === 'Low' ? 'selected' : ''}>Low</option>
                           </select>\`
                        : \`<span class="badge \${riskBadgeClass(b.severity)}">\${escHtml(b.severity)}</span>\`
                      }</td>
                      <td>\${editMode
                        ? \`<select class="edit-select" data-bind="bug" data-bug="\${bIdx}" data-field="status">
                            <option value="Done" \${b.status === 'Done' ? 'selected' : ''}>Done</option>
                            <option value="Open" \${b.status === 'Open' ? 'selected' : ''}>Open</option>
                            <option value="In Progress" \${b.status === 'In Progress' ? 'selected' : ''}>In Progress</option>
                           </select>\`
                        : \`<span class="badge \${b.status === 'Done' ? 'badge-ok' : 'badge-warn'}">\${escHtml(b.status)}</span>\`
                      }</td>
                      <td>\${editMode
                        ? \`<input class="edit-input" data-bind="bug" data-bug="\${bIdx}" data-field="pic" value="\${escHtml(b.pic)}" />\`
                        : escHtml(b.pic)
                      }</td>
                      <td>\${editMode
                        ? \`<textarea class="edit-textarea" data-bind="bug" data-bug="\${bIdx}" data-field="solution">\${escHtml(b.solution)}</textarea>\`
                        : formatRichText(b.solution)
                      }</td>
                      \${editMode ? \`<td><button type="button" class="btn-danger btn-sm" data-action="del-bug" data-bug="\${bIdx}">×</button></td>\` : ''}
                    </tr>
                  \`).join('')}
                </tbody>
              </table>
            </div>
          </section>

          <section class="section-card" id="tahapan-iso">
            <div class="section-kicker">Metodologi &amp; Kualitas</div>
            <h2 class="section-heading">Tahapan Pengujian &amp; Evaluasi ISO/IEC 25010</h2>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Tahapan Pengujian</th>
                    <th>Status</th>
                    <th>Ringkasan Bukti</th>
                  </tr>
                </thead>
                <tbody>
                  \${state.tahapanPengujian.map((t) => \`
                    <tr>
                      <td class="mono">\${t.no}</td>
                      <td style="font-weight:700;">\${escHtml(t.name)}</td>
                      <td><span class="badge \${t.tone === 'ok' ? 'badge-ok' : 'badge-warn'}">\${escHtml(t.status)}</span></td>
                      <td>\${escHtml(t.summary)}</td>
                    </tr>
                  \`).join('')}
                </tbody>
              </table>
            </div>

            <h3 class="sub-heading" style="margin-top:20px;">Evaluasi Karakteristik Kualitas ISO/IEC 25010</h3>
            <div class="iso-grid">
              \${state.isoCharacteristics.map((iso) => \`
                <div class="iso-card">
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;">
                    <h4>\${escHtml(iso.name)}</h4>
                    <span class="badge \${iso.tone === 'ok' ? 'badge-ok' : 'badge-warn'}">\${escHtml(iso.status)}</span>
                  </div>
                  <p><strong>Pertanyaan Kunci:</strong> \${escHtml(iso.question)}</p>
                  <p><strong>Basis Bukti:</strong> \${escHtml(iso.basis)}</p>
                </div>
              \`).join('')}
            </div>
          </section>

          <section class="section-card" id="dokumen-acuan">
            <div class="section-kicker">Referensi &amp; Kepatuhan</div>
            <h2 class="section-heading">Checklist Dokumen Acuan &amp; Catatan Penting</h2>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Dokumen</th>
                    <th>Lokasi / Sumber</th>
                    <th>Status</th>
                    <th>Catatan</th>
                  </tr>
                </thead>
                <tbody>
                  \${state.docsChecklist.map((d) => \`
                    <tr>
                      <td class="mono" style="font-weight:700;">\${escHtml(d.code)}</td>
                      <td style="font-weight:600;">\${escHtml(d.title)}</td>
                      <td class="mono">\${escHtml(d.file)}</td>
                      <td><span class="badge badge-ok">\${escHtml(d.status)}</span></td>
                      <td>\${escHtml(d.note)}</td>
                    </tr>
                  \`).join('')}
                </tbody>
              </table>
            </div>

            <h3 class="sub-heading" style="margin-top:16px;">Yang Perlu Dibaca / Catatan Penting</h3>
            <ul class="note-list">
              \${state.catatanPenting.map((n) => \`<li>\${escHtml(n)}</li>\`).join('')}
            </ul>
          </section>
        \`;
      }

      function renderApp() {
        const summary = computeSummary(state);
        const app = document.getElementById('app');
        app.innerHTML =
          renderHeaderAndSummary(summary) +
          state.modules.map((mod, idx) => renderModule(mod, idx)).join('') +
          renderFooterSections();
        updateToolbarStatus();
      }

      // --- Event Delegation for Inputs (no DOM re-render so focus stays put) ---
      document.getElementById('app').addEventListener('input', function (e) {
        const target = e.target;
        const bind = target.dataset.bind;
        if (!bind) {
          if (target.dataset.filterQ) {
            const modId = target.dataset.filterQ;
            getFilter(modId).q = target.value;
            // Re-render only candidates table for this module while restoring focus
            const modIdx = state.modules.findIndex((m) => m.id === modId);
            if (modIdx >= 0) {
              const selStart = target.selectionStart;
              renderApp();
              const restored = document.querySelector(\`[data-filter-q="\${modId}"]\`);
              if (restored) {
                restored.focus();
                restored.setSelectionRange(selStart, selStart);
              }
            }
          }
          return;
        }

        const modIdx = Number(target.dataset.mod);
        const scIdx = Number(target.dataset.sc);
        const field = target.dataset.field;

        if (bind === 'step') {
          const stIdx = Number(target.dataset.step);
          state.modules[modIdx].selectedScenarios[scIdx].petaLangkah[stIdx][field] = target.value;
        } else if (bind === 'prasyarat') {
          const rIdx = Number(target.dataset.row);
          state.modules[modIdx].selectedScenarios[scIdx].prasyaratTeknis[rIdx][field] = target.value;
        } else if (bind === 'sc-meta') {
          state.modules[modIdx].selectedScenarios[scIdx][field] = target.value;
          if (field === 'title') {
            const scId = state.modules[modIdx].selectedScenarios[scIdx].id;
            const titleEl = document.querySelector(\`#sc-\${CSS.escape(scId)} .scenario-title-text\`);
            if (titleEl) titleEl.textContent = target.value;
          }
        } else if (bind === 'sc-tags') {
          state.modules[modIdx].selectedScenarios[scIdx].tags = target.value.split(',').map((s) => s.trim()).filter(Boolean);
        } else if (bind === 'sc-cands') {
          state.modules[modIdx].selectedScenarios[scIdx].calonDicakup = target.value.split(',').map((s) => s.trim()).filter(Boolean);
        } else if (bind === 'cand') {
          const cIdx = Number(target.dataset.cand);
          state.modules[modIdx].candidates[cIdx][field] = target.value;
        } else if (bind === 'bug') {
          const bIdx = Number(target.dataset.bug);
          state.bugReports[bIdx][field] = target.value;
        }

        saveDraft();
        updateMetricsOnly();
      });

      document.getElementById('app').addEventListener('change', function (e) {
        const t = e.target;
        if (t.dataset.filterPrio) {
          getFilter(t.dataset.filterPrio).priority = t.value;
          renderApp();
          return;
        }
        if (t.dataset.filterDec) {
          getFilter(t.dataset.filterDec).decision = t.value;
          renderApp();
          return;
        }
        if (t.dataset.bind === 'sc-meta' || t.dataset.bind === 'cand' || t.dataset.bind === 'bug') {
          saveDraft();
          renderApp();
        }
      });

      // --- Click Actions ---
      document.getElementById('app').addEventListener('click', function (e) {
        const jumpLink = e.target.closest('[data-jump-sc]');
        if (jumpLink) {
          const scId = jumpLink.dataset.jumpSc;
          openScenarioIds.add(scId);
          renderApp();
          const targetEl = document.getElementById('sc-' + scId);
          if (targetEl) targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          return;
        }

        const catBtn = e.target.closest('[data-filter-cat]');
        if (catBtn) {
          getFilter(catBtn.dataset.filterCat).cat = catBtn.dataset.cat;
          renderApp();
          return;
        }

        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;

        if (action === 'toggle-sc') {
          const scId = btn.dataset.scId;
          if (openScenarioIds.has(scId)) openScenarioIds.delete(scId);
          else openScenarioIds.add(scId);
          const body = document.getElementById('sc-body-' + scId);
          const isOpen = openScenarioIds.has(scId);
          if (body) body.classList.toggle('open', isOpen);
          btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
          const chev = btn.querySelector('.chevron');
          if (chev) chev.textContent = isOpen ? '▾ Tutup' : '▸ Buka';
          return;
        }

        if (action === 'expand-all-global') {
          state.modules.forEach((m) => m.selectedScenarios.forEach((s) => openScenarioIds.add(s.id)));
          renderApp();
          return;
        }

        if (action === 'collapse-all-global') {
          openScenarioIds.clear();
          renderApp();
          return;
        }

        if (action === 'expand-mod') {
          const mod = state.modules[Number(btn.dataset.mod)];
          mod.selectedScenarios.forEach((s) => openScenarioIds.add(s.id));
          renderApp();
          return;
        }

        if (action === 'collapse-mod') {
          const mod = state.modules[Number(btn.dataset.mod)];
          mod.selectedScenarios.forEach((s) => openScenarioIds.delete(s.id));
          renderApp();
          return;
        }

        if (action === 'open-add-sc-mod') {
          openAddScenarioModal(btn.dataset.modId);
          return;
        }

        const modIdx = Number(btn.dataset.mod);
        const scIdx = Number(btn.dataset.sc);

        if (action === 'add-step') {
          const steps = state.modules[modIdx].selectedScenarios[scIdx].petaLangkah;
          steps.push({
            no: steps.length + 1,
            langkah: 'Langkah pengujian baru',
            api: '-',
            ui: '-',
            expected: 'Expected result & kode error (mis. HTTP 200 / HTTP 422)'
          });
          saveDraft();
          renderApp();
          showToast('Langkah baru ditambahkan');
          return;
        }

        if (action === 'del-step') {
          const steps = state.modules[modIdx].selectedScenarios[scIdx].petaLangkah;
          if (steps.length <= 1) {
            showToast('Minimal 1 langkah harus dipertahankan');
            return;
          }
          steps.splice(Number(btn.dataset.step), 1);
          steps.forEach((st, i) => { st.no = i + 1; });
          saveDraft();
          renderApp();
          showToast('Langkah dihapus');
          return;
        }

        if (action === 'move-step-up') {
          const stIdx = Number(btn.dataset.step);
          const steps = state.modules[modIdx].selectedScenarios[scIdx].petaLangkah;
          if (stIdx > 0) {
            const tmp = steps[stIdx - 1];
            steps[stIdx - 1] = steps[stIdx];
            steps[stIdx] = tmp;
            steps.forEach((st, i) => { st.no = i + 1; });
            saveDraft();
            renderApp();
          }
          return;
        }

        if (action === 'move-step-down') {
          const stIdx = Number(btn.dataset.step);
          const steps = state.modules[modIdx].selectedScenarios[scIdx].petaLangkah;
          if (stIdx < steps.length - 1) {
            const tmp = steps[stIdx + 1];
            steps[stIdx + 1] = steps[stIdx];
            steps[stIdx] = tmp;
            steps.forEach((st, i) => { st.no = i + 1; });
            saveDraft();
            renderApp();
          }
          return;
        }

        if (action === 'add-prasyarat') {
          const sc = state.modules[modIdx].selectedScenarios[scIdx];
          if (!sc.prasyaratTeknis) sc.prasyaratTeknis = [];
          sc.prasyaratTeknis.push({ step: 'S' + (sc.prasyaratTeknis.length + 1), persiapan: 'Siapkan data uji', api: '-', expected: 'Siap' });
          saveDraft();
          renderApp();
          return;
        }

        if (action === 'del-prasyarat') {
          state.modules[modIdx].selectedScenarios[scIdx].prasyaratTeknis.splice(Number(btn.dataset.row), 1);
          saveDraft();
          renderApp();
          return;
        }

        if (action === 'del-sc') {
          const sc = state.modules[modIdx].selectedScenarios[scIdx];
          if (confirm('Hapus scenario ' + sc.id + ' (' + sc.title + ')?')) {
            state.modules[modIdx].selectedScenarios.splice(scIdx, 1);
            openScenarioIds.delete(sc.id);
            saveDraft();
            renderApp();
            showToast('Scenario ' + sc.id + ' dihapus');
          }
          return;
        }

        if (action === 'add-cand') {
          const mod = state.modules[modIdx];
          const nextNo = mod.candidates.length + 1;
          mod.candidates.push({
            id: 'C-' + mod.id.toUpperCase().slice(0, 4) + '-' + String(nextNo).padStart(2, '0'),
            title: 'Calon scenario baru untuk ' + mod.name,
            categories: ['functional'],
            risk: 'medium',
            priority: 'P1',
            decision: 'needs-clarification'
          });
          saveDraft();
          renderApp();
          showToast('Calon scenario ditambahkan');
          return;
        }

        if (action === 'del-cand') {
          state.modules[modIdx].candidates.splice(Number(btn.dataset.cand), 1);
          saveDraft();
          renderApp();
          return;
        }

        if (action === 'add-bug') {
          const nextNum = String(state.bugReports.length + 1).padStart(3, '0');
          state.bugReports.push({
            id: 'BUG-FF-' + nextNum,
            title: 'Temuan bug baru',
            severity: 'Medium',
            status: 'Open',
            pic: 'Developer / QA',
            solution: 'Tindak lanjut perbaikan dan verifikasi ulang'
          });
          saveDraft();
          renderApp();
          showToast('Bug report ditambahkan');
          return;
        }

        if (action === 'del-bug') {
          state.bugReports.splice(Number(btn.dataset.bug), 1);
          saveDraft();
          renderApp();
        }
      });

      // --- Toolbar Actions ---
      document.getElementById('btn-toggle-edit').addEventListener('click', function () {
        editMode = !editMode;
        if (editMode && openScenarioIds.size === 0 && state.modules.length > 0 && state.modules[0].selectedScenarios.length > 0) {
          openScenarioIds.add(state.modules[0].selectedScenarios[0].id);
        }
        renderApp();
        showToast(editMode ? 'Mode Edit diaktifkan' : 'Mode Edit dinonaktifkan');
      });

      const dialog = document.getElementById('add-scenario-dialog');
      function openAddScenarioModal(preselectModId) {
        const modSel = document.getElementById('new-sc-module');
        modSel.innerHTML = state.modules.map((m) => \`<option value="\${escHtml(m.id)}">\${escHtml(m.name)}</option>\`).join('');
        if (preselectModId) modSel.value = preselectModId;
        suggestNextScenarioId();
        dialog.showModal();
      }

      function suggestNextScenarioId() {
        const modId = document.getElementById('new-sc-module').value;
        const mod = state.modules.find((m) => m.id === modId);
        if (!mod) return;
        const prefix = 'SC-' + mod.id.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5) + '-';
        const num = String(mod.selectedScenarios.length + 1).padStart(2, '0');
        document.getElementById('new-sc-id').value = prefix + num;
      }

      document.getElementById('new-sc-module').addEventListener('change', suggestNextScenarioId);
      document.getElementById('btn-open-add-sc').addEventListener('click', () => openAddScenarioModal(''));
      document.getElementById('btn-close-dialog').addEventListener('click', () => dialog.close());
      document.getElementById('btn-cancel-dialog').addEventListener('click', () => dialog.close());

      document.getElementById('add-scenario-form').addEventListener('submit', function (e) {
        e.preventDefault();
        const modId = document.getElementById('new-sc-module').value;
        const mod = state.modules.find((m) => m.id === modId);
        if (!mod) return;

        const id = document.getElementById('new-sc-id').value.trim();
        const title = document.getElementById('new-sc-title').value.trim();
        const newSc = {
          id,
          title,
          tags: document.getElementById('new-sc-tags').value.split(',').map((s) => s.trim()).filter(Boolean),
          risk: document.getElementById('new-sc-risk').value,
          priority: document.getElementById('new-sc-priority').value,
          tipe: document.getElementById('new-sc-tipe').value.trim() || 'happy-path',
          peran: document.getElementById('new-sc-peran').value.trim() || 'Admin',
          lapis: document.getElementById('new-sc-lapis').value.trim() || 'E2E',
          sesi: 'Manual / Live CRUD',
          status: 'terimplementasi',
          sumber: document.getElementById('new-sc-sumber').value.trim() || 'Input Manual SQA',
          petaLangkah: [
            {
              no: 1,
              langkah: document.getElementById('new-sc-step1').value.trim(),
              api: document.getElementById('new-sc-api1').value.trim() || '-',
              ui: document.getElementById('new-sc-ui1').value.trim() || '-',
              expected: document.getElementById('new-sc-exp1').value.trim()
            }
          ],
          calonDicakup: []
        };

        mod.selectedScenarios.push(newSc);
        openScenarioIds.add(id);
        saveDraft();
        renderApp();
        dialog.close();
        e.target.reset();
        const card = document.getElementById('sc-' + id);
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showToast('Scenario ' + id + ' berhasil ditambahkan');
      });

      document.getElementById('btn-download-html').addEventListener('click', function () {
        const clone = document.documentElement.cloneNode(true);
        const appClone = clone.querySelector('#app');
        if (appClone) appClone.innerHTML = '<div style="padding:24px;text-align:center;color:#54625a;">Memuat Peta Langkah FoodFlow...</div>';

        const dlgClone = clone.querySelector('#add-scenario-dialog');
        if (dlgClone) dlgClone.removeAttribute('open');

        const toastClone = clone.querySelector('#toast');
        if (toastClone) {
          toastClone.classList.remove('show');
          toastClone.textContent = '';
        }

        const editBannerClone = clone.querySelector('#edit-banner');
        if (editBannerClone) editBannerClone.style.display = 'none';

        const btnToggleClone = clone.querySelector('#btn-toggle-edit');
        if (btnToggleClone) {
          btnToggleClone.classList.remove('btn-edit-active');
          btnToggleClone.textContent = 'Mode Edit: Nonaktif';
        }

        const exportState = deepClone(state);
        exportState.meta.builtAt = new Date().toISOString().replace('T', ' ').slice(0, 19) + ' UTC';
        const safeJson = JSON.stringify(exportState, null, 2).replace(/</g, '\\\\u003c');
        const dataScript = clone.querySelector('#peta-data');
        if (dataScript) dataScript.textContent = safeJson;

        const htmlOut = '<!DOCTYPE html>\\n' + clone.outerHTML;
        const blob = new Blob([htmlOut], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        const stamp = new Date().toISOString().slice(0, 10);
        a.download = 'peta-langkah-foodflow-' + stamp + '.html';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        showToast('File HTML mandiri terbaru berhasil diunduh');
      });

      document.getElementById('btn-export-json').addEventListener('click', function () {
        const blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'peta-langkah-foodflow-' + new Date().toISOString().slice(0, 10) + '.json';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        showToast('Dataset JSON diekspor');
      });

      const importInput = document.getElementById('input-import-json');
      document.getElementById('btn-import-json').addEventListener('click', () => importInput.click());
      importInput.addEventListener('change', function () {
        const file = importInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function () {
          try {
            const parsed = JSON.parse(String(reader.result));
            if (!parsed || !Array.isArray(parsed.modules) || !parsed.meta) {
              throw new Error('Struktur JSON tidak sesuai skema peta-langkah-data.json');
            }
            state = parsed;
            saveDraft();
            renderApp();
            showToast('Dataset JSON berhasil diimpor');
          } catch (err) {
            alert('Gagal mengimpor JSON: ' + err.message);
          } finally {
            importInput.value = '';
          }
        };
        reader.readAsText(file, 'utf8');
      });

      document.getElementById('btn-reset-data').addEventListener('click', function () {
        if (!confirm('Reset seluruh perubahan Mode Edit ke data bawaan HTML?')) return;
        localStorage.removeItem(STORAGE_KEY);
        hasLocalDraft = false;
        state = deepClone(embeddedRaw);
        renderApp();
        showToast('Data dikembalikan ke bawaan awal');
      });

      document.getElementById('btn-print').addEventListener('click', () => window.print());

      // Initial render (open first scenario of first module for convenience)
      if (state.modules.length > 0 && state.modules[0].selectedScenarios.length > 0) {
        openScenarioIds.add(state.modules[0].selectedScenarios[0].id);
      }
      renderApp();
    })();
  </script>
</body>
</html>
`;

fs.writeFileSync(outputHtmlPath, html, 'utf8');
console.log(`Generated standalone HTML: ${outputHtmlPath}`);
