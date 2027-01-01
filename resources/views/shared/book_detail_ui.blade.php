<style>
/* MindBridger detail pages. Scope to the page cards; keep every modal's own
   layout, stacking, and toolbar rules intact. No transforms or overflow clips
   on containers that hold the full-screen PDF/bilingual modal. */
.mb-detail-shell {max-width:1100px;margin-inline:auto;}
.mb-detail-toolbar {margin-top:.65rem!important;margin-bottom:.8rem;}
.mb-detail-toolbar .book-content-wrapper {margin:0;padding:0;background:transparent;border:0;box-shadow:none;}
.mb-detail-toolbar .book-header {display:flex;flex-wrap:wrap;gap:.5rem;align-items:center!important;border:1px solid #dce5ed;background:#fff;border-radius:10px;padding:.75rem 1rem;box-shadow:0 3px 14px rgba(35,58,80,.05);}
.mb-detail-toolbar .book-header > label,.mb-detail-toolbar .action-icon-wrapper {margin:0!important;display:inline-flex;align-items:center;}
.mb-detail-toolbar .book-header > label:has(.badge) {gap:.45rem;flex-wrap:wrap;}
.mb-detail-toolbar .book-header .btn {margin:0!important;min-height:36px;border-radius:7px;white-space:normal;display:inline-flex;align-items:center;justify-content:center;padding:.4rem .75rem;}
.mb-detail-toolbar .book-header .badge {font-size:.83rem;padding:.43rem .65rem;border-radius:6px;}
.mb-detail-toolbar .book-header .badge-success {background:#52658a;color:#fff;}
.mb-detail-toolbar .book-header .btn-primary {background:#426f91;border-color:#426f91;}
.mb-detail-toolbar .book-header .action-icon-wrapper {min-width:38px;justify-content:center;min-height:38px;background:#f4f7fa;border:1px solid #e0e8ef;border-radius:7px;}
.mb-detail-toolbar .book-header .action-icon-wrapper i {font-size:21px!important;}
.mb-detail-toolbar .book-header img.img-icon-pointer {width:42px;height:42px;object-fit:contain;margin:0!important;}
.mb-detail-body {border:1px solid #dce5ed;border-radius:13px;background:#f5f8fb;box-shadow:0 6px 22px rgba(35,58,80,.07);padding:0!important;margin:0!important;}
.mb-detail-content {padding:1.15rem!important;}
.mb-detail-card {background:#fff;border:1px solid #dce5ed;border-radius:10px;padding:1.15rem;margin:0 0 1rem;min-width:0;}
.mb-detail-heading {font-size:1.06rem;font-weight:650;color:#29455e;margin:0 0 .9rem;padding-bottom:.7rem;border-bottom:1px solid #e6edf3;overflow-wrap:anywhere;}
.mb-detail-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem 1.1rem;}
.mb-detail-field {min-width:0;margin:0;}
.mb-detail-field > .mb-detail-label {display:block;font-weight:600;font-size:.88rem;color:#63778a;padding:0;margin:0 0 .3rem;overflow-wrap:anywhere;}
.mb-detail-field > .mb-detail-value,.mb-detail-field > .col-md-9 {flex:0 0 100%;max-width:100%;padding:0;width:100%;min-width:0;color:#243649;overflow-wrap:anywhere;}
.mb-detail-value > .form-control,.mb-detail-field > .col-md-9 > .form-control {display:block;padding:0;min-height:0;height:auto;white-space:normal;line-height:1.6;color:inherit;background:transparent;margin:0;}
.mb-detail-field > .col-md-9 > .container {padding-inline:0;margin:0!important;max-width:none;}
.mb-detail-wide {grid-column:1/-1;}
.mb-detail-identity {display:flex;align-items:flex-start;gap:1.3rem;min-width:0;}
.mb-detail-identity-text {flex:1;min-width:0;}
.mb-detail-cover {flex:0 0 132px;min-width:0;}
.mb-detail-cover > img,.mb-detail-cover .mb-detail-value > img,.mb-detail-cover .col-md-9 > img {display:block;width:132px;height:auto;max-height:198px;object-fit:contain;border-radius:6px;box-shadow:0 3px 10px rgba(30,48,64,.13);}
.mb-detail-title {font-size:clamp(1.3rem,2.5vw,1.9rem);font-weight:700;color:#263f56;line-height:1.3;margin:0 0 .8rem;overflow-wrap:anywhere;}
.mb-detail-history-heading {font-size:1.12rem;color:#29455e;font-weight:650;margin:0 0 .95rem;}
.mb-detail-card #mbDetailReadingProgress {margin:1.1rem 0 0!important;padding-top:.85rem;border-top:1px solid #e6edf3;display:flex;gap:.5rem;}
.mb-detail-card #mbDetailReadingProgress > .col-md-3,.mb-detail-card #mbDetailReadingProgress > .col-md-9 {flex:0 0 100%;max-width:100%;padding:0;text-align:start!important;}
.mb-detail-card #mbDetailReadingProgress > .col-md-3 {color:#63778a;font-size:.9rem;}
.mb-detail-card #mbDetailReadingProgress[hidden] {display:none!important;}
.mb-detail-card #tocAccordion {width:100%;margin:0;min-width:0;}
.mb-detail-card .mb-detail-toc-field > .mb-detail-value,.mb-detail-card .mb-detail-toc-field > .col-md-9 {padding:0;}
.mb-detail-card > .mb-detail-field + .mb-detail-field {margin-top:.8rem;}
.mb-detail-description {color:#2b3d4e;line-height:1.75;overflow-wrap:anywhere;max-height:600px;overflow:auto;}
.mb-detail-description p:last-child {margin-bottom:0;}
.mb-detail-description img {max-width:100%;height:auto;}
.mb-detail-description table {display:block;max-width:100%;overflow:auto;border-collapse:collapse;}
.mb-detail-description td,.mb-detail-description th {border:1px solid #dce5ed;padding:.45rem;}
.mb-detail-description pre {white-space:pre-wrap;overflow-wrap:anywhere;}
.mb-detail-description blockquote {border-inline-start:3px solid #a9bfce;padding-inline-start:1rem;color:#506679;}
.mb-detail-actions {display:flex;justify-content:flex-end;}
.mb-detail-actions .btn {border-radius:7px;min-width:105px;}
.mb-detail-copies {margin-top:1rem;}
.mb-detail-copies .table {margin:0;}
.mb-detail-copies th {color:#415970;background:#edf3f7;border-top:0;}
@media(max-width:767px) {
 .mb-detail-shell {padding-inline:10px;}
 .mb-detail-content {padding:.7rem!important;}
 .mb-detail-card {padding:.85rem;margin-bottom:.7rem;}
 .mb-detail-grid {grid-template-columns:minmax(0,1fr);gap:.65rem;}
 .mb-detail-identity {gap:.85rem;}
 .mb-detail-cover {flex-basis:85px;}
 .mb-detail-cover > img,.mb-detail-cover .mb-detail-value > img,.mb-detail-cover .col-md-9 > img {width:85px;max-height:128px;}
 .mb-detail-toolbar .book-header {padding:.65rem;gap:.35rem;}
 .mb-detail-toolbar .book-header .btn {font-size:.82rem;}
}

/* MindBridger metadata separators v2: metadata only, not ToC or reader modals. */
.mb-detail-card .mb-detail-grid {row-gap:0;}
.mb-detail-card .mb-detail-grid > .mb-detail-field {
    border-bottom:1px solid #e5e7eb;
    padding:.65rem 0 .75rem;
    min-width:0;
}
.mb-detail-card .mb-detail-grid > .mb-detail-field > .mb-detail-label {
    margin-bottom:.35rem;
}
/* Keep an actual value slot even if the field has no value. */
.mb-detail-card .mb-detail-grid > .mb-detail-field > .col-md-9,
.mb-detail-card .mb-detail-grid > .mb-detail-field > .mb-detail-value {
    min-height:1.5em;
}
</style>
