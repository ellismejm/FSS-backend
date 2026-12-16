<!doctype html>
<html lang="en-PH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Field Setup Scheduler') · FSS</title>
    <style>
        :root{font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#243126;background:#f5f7f3;font-synthesis:none;text-rendering:optimizeLegibility;--green:#395120;--green-2:#557a3b;--muted:#718071;--line:#e3e9e0;--surface:#fff;--danger:#a43e35}
        *{box-sizing:border-box}body{margin:0;min-width:320px;font-size:14px}a{color:var(--green-2);text-decoration:none}a:hover{text-decoration:underline}button,input,select,textarea{font:inherit}button,.button{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid var(--green);border-radius:8px;padding:9px 13px;background:var(--green);color:#fff;font-weight:700;font-size:12px;cursor:pointer;text-decoration:none}button:hover,.button:hover{background:#2c411a;color:#fff;text-decoration:none}.button.secondary,button.secondary{background:#fff;color:var(--green);border-color:#d6dfd1}.button.danger,button.danger{background:#fff;color:var(--danger);border-color:#e8c9c5}.muted,small{color:var(--muted)}.card{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 2px 10px rgba(31,52,25,.035)}.page-shell{width:min(1500px,100%);margin:0 auto;padding:28px 30px 52px}.site-header{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20}.site-header-inner{width:min(1500px,100%);margin:auto;padding:12px 30px;display:flex;align-items:center;justify-content:space-between;gap:20px}.brand{display:flex;align-items:center;gap:10px;color:var(--green);font-weight:850;letter-spacing:.02em;white-space:nowrap}.brand-mark{width:34px;height:34px;border-radius:10px;background:#eaf1e4;display:grid;place-items:center;font-size:19px}.brand small{display:block;font-size:9px;letter-spacing:.12em}.main-nav{display:flex;align-items:center;gap:4px;flex-wrap:wrap}.main-nav a{padding:9px 10px;border-radius:8px;color:#52604f;font-size:11px;font-weight:700;white-space:nowrap}.main-nav a[aria-current=page],.main-nav a:hover{background:#edf3e9;color:var(--green);text-decoration:none}.header-user{display:flex;align-items:center;gap:10px;font-size:11px;white-space:nowrap}.header-user form{margin:0}.header-user button{padding:7px 10px}.page-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}.page-heading h1{font-size:27px;letter-spacing:-.035em;margin:4px 0 7px;color:#263526}.page-heading p{margin:0;font-size:12px}.eyebrow{font-size:9px;letter-spacing:.13em;font-weight:850;color:#66834d}.overview-welcome{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:22px}.overview-welcome h1{font-size:28px;margin:5px 0}.overview-welcome p{color:var(--muted);font-size:12px}.overview-eyebrow{font-size:9px;letter-spacing:.14em;font-weight:850;color:var(--green-2)}.overview-date{text-align:right;display:grid;gap:4px}.overview-date span{font-size:11px;color:var(--muted)}.overview-date strong{font-size:13px}.overview-season-banner,.field-season-banner{display:flex;align-items:center;gap:15px;padding:18px 20px;border-radius:14px;background:#eaf1e4;border:1px solid #dbe6d3;margin-bottom:24px}.season-banner-icon{font-size:28px}.season-banner-copy{display:grid;gap:4px;flex:1}.season-banner-copy span,.field-season-kicker{font-size:9px;letter-spacing:.1em;font-weight:850;color:#60794c}.season-banner-copy strong{font-size:19px;color:var(--green)}.season-banner-copy small{font-size:11px}.overview-section-heading,.field-section-heading,.user-table-heading,.overview-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.overview-section-heading{margin:24px 0 12px}.overview-section-heading h2,.overview-panel h2,.overview-attention h2,.overview-audit h2,.field-section-heading h2,.user-table-heading h2{font-size:16px;margin:0 0 4px}.overview-section-heading p,.overview-panel-heading p,.field-section-heading p,.user-table-heading p{font-size:11px;margin:0;color:var(--muted)}.overview-activity-grid,.overview-resource-grid,.field-overview-cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.overview-stat,.overview-resource,.field-overview-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:15px;display:grid;gap:6px;color:inherit}.overview-stat:hover,.overview-resource:hover{border-color:#b9cbaa;text-decoration:none}.stat-label,.overview-stat small,.overview-resource small,.field-overview-card small{font-size:9px;color:var(--muted);font-weight:800;letter-spacing:.06em}.overview-stat strong,.overview-resource strong,.field-overview-card strong{font-size:25px;color:#29382a}.stat-icon,.resource-icon,.field-overview-icon{font-size:19px;color:var(--green-2)}.overview-stat small,.overview-resource em{font-size:10px;font-style:normal}.overview-progress{padding:17px;margin-top:14px}.overview-progress-heading,.performance-progress-heading{display:flex;justify-content:space-between;align-items:center;gap:12px}.overview-progress-heading p{font-size:10px;color:var(--muted);margin:5px 0}.overview-percent{font-size:23px;color:var(--green)}.overview-progress-track,.field-progress-track,.performance-progress-track{height:9px;background:#edf1ea;border-radius:99px;overflow:hidden}.overview-progress-track span,.field-progress-track span,.performance-progress-track span{display:block;height:100%;background:#67904e;border-radius:99px}.overview-resource-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.overview-resource{grid-template-columns:auto 1fr auto;align-items:center}.overview-resource span:nth-child(2){display:grid;gap:4px}.overview-lower-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-top:18px}.overview-panel,.overview-attention,.overview-audit{padding:17px}.overview-panel-heading{margin-bottom:15px}.overview-bars,.overview-template-row{display:grid;gap:12px}.overview-bar-row{display:grid;grid-template-columns:70px 1fr 25px;gap:10px;align-items:center;font-size:10px}.overview-bar-track,.overview-template-track{height:8px;background:#edf1ea;border-radius:99px;overflow:hidden}.overview-bar-track i,.overview-template-track i{display:block;height:100%;background:#73965d;border-radius:99px}.overview-template-row>div:first-child{display:flex;justify-content:space-between;font-size:10px;margin-bottom:5px}.overview-empty,.empty-state{padding:24px;text-align:center;color:var(--muted);font-size:12px}.overview-attention,.overview-audit{margin-top:16px}.attention-list{display:grid}.attention-item{display:flex;align-items:center;gap:10px;padding:11px 0;border-top:1px solid var(--line);color:inherit}.attention-mark{display:grid;place-items:center;width:25px;height:25px;border-radius:50%;background:#fff1e7;color:#a85a30;font-weight:900}.attention-copy{display:grid;gap:3px;flex:1}.attention-copy small{font-size:10px}.attention-item>b{font-size:10px}.table-wrap{width:100%;overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:11px}th,td{padding:11px 12px;text-align:left;border-bottom:1px solid #edf0eb;vertical-align:middle}th{font-size:9px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);background:#f8faf7;white-space:nowrap}td small{display:block;font-size:10px;margin-top:4px}.table-card{overflow:hidden}.table-actions,.actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.table-actions form{margin:0}.table-actions .button,.table-actions button{padding:7px 9px;font-size:10px}.field-season-banner{justify-content:space-between}.field-season-banner h2{font-size:20px;margin:5px 0}.field-season-banner p{font-size:11px;color:var(--muted);margin:0}.field-season-current{text-align:right;display:grid;gap:4px}.field-season-current span{font-size:10px;color:var(--muted)}.field-season-current strong{font-size:13px}.field-overview-cards{margin:16px 0}.field-overview-card{grid-template-columns:auto 1fr;align-items:center}.field-overview-card>div{display:grid;gap:4px}.field-filter-card{padding:17px;margin-bottom:16px}.field-filter-grid,.user-filter-bar,.performance-filters{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}.field-filter-grid>div,.user-filter-bar label,.performance-filters label{display:grid;gap:6px;font-size:10px;font-weight:750;color:var(--muted)}input,select,textarea{width:100%;border:1px solid #dce4d8;border-radius:8px;background:#fff;padding:9px 10px;color:#283529;font-size:12px}input:focus,select:focus,textarea:focus{outline:2px solid #c8d9bc;border-color:#88a675}.field-filter-actions,.user-filter-actions,.performance-filter-actions{display:flex;align-items:end;gap:7px}.field-result-count{font-size:10px;color:var(--muted)}.field-setups-table{min-width:1050px}.field-progress-label{display:flex;justify-content:space-between;font-size:10px;margin-bottom:6px}.field-progress-cell{min-width:110px}.field-progress-cell small{font-size:9px}.season-chip,.user-role-badge,.user-status-pill,.user-you-badge{display:inline-block;padding:4px 7px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:800}.season-wet{background:#eaf3fb;color:#35658b}.user-role-overview{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:16px 0}.user-total-card{display:grid;gap:5px;padding:14px;background:#fff;border:1px solid var(--line);border-radius:12px;color:inherit}.user-total-card.selected{border-color:#8eaa7c;background:#f4f8f1}.user-total-card span{font-size:10px;color:var(--muted);font-weight:750}.user-total-card strong{font-size:24px}.user-total-card small{font-size:9px;line-height:1.4}.user-filter-bar,.performance-filters{grid-template-columns:2fr 1fr 1fr auto;padding:15px;margin:14px 0}.user-management-table{min-width:980px}.user-field-counts{display:grid;gap:4px;font-size:10px}.user-field-counts strong{display:inline}.user-status-pill.active{background:#e8f4e9;color:#347347}.user-status-pill.inactive{background:#faecea;color:#a44338}.user-role-reference{margin-top:24px}.user-role-reference h2{font-size:16px}.user-role-reference-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}.user-role-reference-grid article{padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff}.user-role-reference-grid p{font-size:10px;color:var(--muted);line-height:1.5}.login-card{width:min(430px,100%);margin:8vh auto;padding:25px}.login-card h1{font-size:22px;margin-top:0}.login-card form{display:grid;gap:9px}.login-card label{font-size:11px;font-weight:750}.remember-label{display:flex;align-items:center;gap:8px}.remember-label input{width:auto}.form-hint{font-size:10px}.performance-heading{align-items:flex-end}.performance-actions{display:flex;gap:8px;flex-wrap:wrap}.performance-filters{grid-template-columns:repeat(3,minmax(150px,1fr)) auto}.performance-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0}.performance-kpis article{display:grid;gap:5px;padding:17px;border:1px solid var(--line);border-radius:13px;background:#fff}.performance-kpis small{font-size:9px;font-weight:850;letter-spacing:.06em;color:var(--muted)}.performance-kpis strong{font-size:26px}.performance-kpis span{font-size:10px;color:var(--muted);line-height:1.45}.performance-progress{padding:18px}.performance-progress-heading div{display:grid;gap:4px}.performance-progress-heading strong{font-size:13px}.performance-progress-heading span,.performance-progress p{font-size:10px;color:var(--muted)}.performance-progress-heading>b{font-size:24px;color:var(--green)}.performance-progress-track{margin-top:13px}.performance-progress p{margin:9px 0 0}.performance-section-heading{margin:24px 0 10px}.performance-section-heading h2{font-size:19px;margin:0}.performance-section-heading p{font-size:11px;margin:4px 0 0}.performance-table{width:100%;min-width:1120px;border-collapse:collapse;font-size:11px}.performance-table th,.performance-table td{padding:10px 11px;border-bottom:1px solid #edf1ed;text-align:left;vertical-align:top;white-space:nowrap}.performance-table th{font-size:9px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);background:#f8faf8}.performance-table td small{display:block;color:var(--muted);font-size:9px;margin-top:3px}.performance-rate{font-weight:850;color:var(--green)}.performance-overdue{color:#a33f32;font-weight:850}.performance-result{display:inline-block;padding:4px 7px;border-radius:99px;background:#eef2ed;font-size:9px;font-weight:800}.result-early,.result-on-time{background:#e8f4e9;color:#2d7040}.result-late,.result-overdue{background:#fbeceb;color:#a13f35}.performance-detail-table,.performance-trend-table{min-width:1050px}.performance-note{padding:12px 16px;margin:0;color:var(--muted);font-size:10px;line-height:1.6}.performance-trend-heading{display:flex;align-items:end;justify-content:space-between;gap:12px}.performance-trend-scope{font-size:10px;font-weight:750;color:var(--green);background:#edf4e9;padding:7px 10px;border-radius:99px}.performance-trends{padding:16px}.performance-trend-chart{display:flex;align-items:end;gap:clamp(10px,2vw,24px);height:210px;padding:12px 8px 4px;margin-bottom:18px;border-bottom:1px solid var(--line);overflow-x:auto}.performance-trend-column{display:flex;flex-direction:column;align-items:center;justify-content:end;gap:5px;min-width:54px;height:100%;flex:1}.performance-trend-column>strong{font-size:10px}.performance-trend-bar-track{height:135px;width:min(42px,75%);display:flex;align-items:end;border-radius:7px 7px 2px 2px;background:#edf1ec;overflow:hidden}.performance-trend-bar-track span{display:block;width:100%;min-height:2px;background:#5b914e;border-radius:6px 6px 0 0}.performance-trend-column small{font-size:9px;color:var(--muted)}.performance-trend-column b{font-size:10px}.trend-improved{font-weight:800;color:#2d7040}.trend-declined{font-weight:800;color:#a13f35}.user-management-heading,.user-heading-actions{display:flex;gap:10px}.alert{padding:11px 14px;border-radius:9px;margin-bottom:14px;background:#eaf4e8;color:#315d31;font-size:12px}.alert-error{background:#fbeceb;color:#963d35}.pagination{display:flex;gap:6px;list-style:none;padding:15px 0}.pagination a,.pagination span{display:block;padding:7px 10px;border:1px solid var(--line);border-radius:7px;background:#fff;font-size:11px}
        @media(max-width:1100px){.site-header-inner{align-items:flex-start;flex-direction:column;gap:8px}.main-nav{width:100%}.overview-activity-grid,.field-overview-cards,.performance-kpis,.audit-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.user-role-reference-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:700px){.page-shell{padding:19px 14px 38px}.site-header-inner{padding:10px 14px}.main-nav{overflow-x:auto;flex-wrap:nowrap}.header-user{width:100%;justify-content:space-between}.page-heading,.overview-welcome{flex-direction:column}.overview-date{text-align:left}.overview-resource-grid,.overview-lower-grid{grid-template-columns:1fr}.field-filter-grid,.user-filter-bar,.performance-filters,.audit-filters{grid-template-columns:1fr}.audit-filters .audit-search{grid-column:auto}.audit-section-heading,.audit-log-heading{align-items:flex-start;flex-direction:column}.audit-heading-actions{width:100%}.audit-heading-actions>*{flex:1}.user-role-overview{grid-template-columns:repeat(2,minmax(0,1fr))}.user-role-reference-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.field-season-banner{align-items:flex-start;flex-direction:column}.field-season-current{text-align:left}.performance-kpis,.audit-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.performance-actions{width:100%}.performance-actions>*{flex:1}.performance-trend-heading{align-items:flex-start;flex-direction:column}.audit-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-heading-actions{width:100%}.audit-heading-actions>*{flex:1}.audit-filter-heading,.audit-log-toolbar{align-items:flex-start;flex-direction:column}.audit-pagination{align-items:flex-start;flex-direction:column}}
        @media(max-width:420px){.overview-activity-grid,.field-overview-cards,.performance-kpis{grid-template-columns:1fr}.user-role-overview{grid-template-columns:1fr}}
        @media print{.site-header,.page-heading .performance-actions,.performance-filters,.user-filter-bar{display:none!important}.page-shell{max-width:none;padding:0}.table-wrap{overflow:visible}.performance-table{min-width:0;font-size:8px}.performance-table th,.performance-table td{padding:5px 4px;white-space:normal}.performance-trend-chart{break-inside:avoid}.audit-heading-actions,.audit-filter-card,.audit-pagination,.audit-integrity-note{display:none!important}.audit-table{min-width:0;font-size:8px}.audit-table th,.audit-table td{padding:5px 4px}.audit-detail summary{display:none}.audit-detail-content{display:block!important;border:0;padding:0}.audit-detail-content pre{max-height:none}}
        .division-form{display:grid;grid-template-columns:2fr 1fr 2fr auto;gap:12px;align-items:end}.division-form label{display:grid;gap:6px;font-size:10px;font-weight:750;color:var(--muted)}.division-inline-edit{display:grid;grid-template-columns:1fr 100px 1fr auto;gap:6px;margin-top:8px}.division-inline-edit[hidden]{display:none}@media(max-width:800px){.division-form,.division-inline-edit{grid-template-columns:1fr}}

        .audit-heading-actions{display:flex;gap:8px;flex-wrap:wrap}.audit-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}.audit-kpis article{display:grid;gap:6px;padding:16px;background:#fff;border:1px solid var(--line);border-radius:12px}.audit-kpis article>span{font-size:9px;letter-spacing:.06em;text-transform:uppercase;font-weight:850;color:var(--muted)}.audit-kpis article>strong{font-size:27px;color:#29382a}.audit-kpis article>small{font-size:10px}.audit-kpis .audit-kpi-warning>strong{color:#a44338}.audit-filter-card{padding:17px;margin-bottom:16px}.audit-section-heading,.audit-log-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.audit-section-heading h2,.audit-log-heading h2{font-size:16px;margin:0 0 4px}.audit-section-heading p,.audit-log-heading p{font-size:10px;color:var(--muted);margin:0}.audit-match-count,.audit-result-count{font-size:10px;color:var(--muted);font-weight:750;white-space:nowrap}.audit-filters{display:grid;grid-template-columns:2fr repeat(3,minmax(130px,1fr));gap:11px;margin-top:15px}.audit-filters label{display:grid;gap:6px;font-size:10px;font-weight:750;color:var(--muted)}.audit-filters .audit-search{grid-column:span 2}.audit-filter-actions{display:flex;align-items:end;gap:7px}.audit-filter-actions>*{white-space:nowrap}.audit-log-card{overflow:hidden}.audit-log-heading{padding:16px 17px}.audit-table{min-width:1100px}.audit-table td{vertical-align:top}.audit-table td>small{max-width:240px;overflow-wrap:anywhere;line-height:1.45}.audit-action-tag,.audit-source-tag{display:inline-block;padding:5px 8px;border-radius:7px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:850;overflow-wrap:anywhere}.audit-action-tag.warning{background:#faecea;color:#a44338}.audit-source-tag{text-transform:capitalize;background:#f0f2ee;color:#566252}.audit-timestamp{white-space:nowrap}.audit-details summary{cursor:pointer;color:var(--green);font-size:10px;font-weight:800;white-space:nowrap}.audit-detail-panel{position:relative;z-index:2;width:min(420px,75vw);padding:12px;margin-top:8px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(30,45,25,.12)}.audit-detail-panel dl{display:grid;grid-template-columns:90px 1fr;gap:6px;margin:0;font-size:10px}.audit-detail-panel dt{color:var(--muted);font-weight:800}.audit-detail-panel dd{margin:0;overflow-wrap:anywhere}.audit-detail-panel h4{font-size:10px;margin:12px 0 6px}.audit-detail-panel pre{max-height:220px;overflow:auto;padding:10px;border-radius:7px;background:#f6f8f5;font-size:9px;white-space:pre-wrap;overflow-wrap:anywhere}.audit-user-agent{max-width:260px}.audit-pagination{padding:0 16px}.audit-integrity-note{font-size:10px;line-height:1.6;color:var(--muted);margin:13px 2px}.audit-integrity-note strong{color:var(--green)}

        .audit-heading{align-items:center}.audit-heading-actions{display:flex;gap:8px;flex-wrap:wrap}.audit-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}.audit-stat-card{display:grid;gap:6px;padding:16px;border:1px solid var(--line);border-radius:12px;background:#fff}.audit-stat-card>span{font-size:9px;letter-spacing:.07em;font-weight:850;color:var(--muted)}.audit-stat-card>strong{font-size:27px;color:#29382a}.audit-stat-card>small{font-size:10px}.audit-stat-warning>strong{color:#a34c3d}.audit-filter-card{padding:18px;margin:16px 0}.audit-filter-heading,.audit-log-toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px}.audit-filter-heading h2,.audit-log-toolbar h2{font-size:16px;margin:0 0 4px}.audit-filter-heading p,.audit-log-toolbar p{font-size:10px;color:var(--muted);margin:0}.audit-result-count{font-size:10px;font-weight:800;color:var(--green);background:#edf4e9;border-radius:99px;padding:7px 10px}.audit-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}.audit-filter-grid label{display:grid;gap:6px;font-size:10px;font-weight:750;color:var(--muted)}.audit-filter-actions{display:flex;gap:8px}.audit-log-card{overflow:hidden}.audit-log-toolbar{padding:17px 18px;border-bottom:1px solid var(--line)}.audit-readonly-pill{font-size:9px;font-weight:850;letter-spacing:.06em;color:#386b43;background:#eaf4e8;border-radius:99px;padding:7px 10px;white-space:nowrap}.audit-table{min-width:1050px}.audit-table td{padding:13px 12px}.audit-category-tag{display:inline-block;background:#edf3e9;color:#49683a;border-radius:99px;padding:4px 7px;font-size:8px;font-weight:850;margin-bottom:5px}.audit-action-name{display:block;font-size:10px}.audit-time{white-space:nowrap}.audit-detail summary{cursor:pointer;color:var(--green);font-size:10px;font-weight:800}.audit-detail-content{min-width:210px;max-width:360px;padding:10px;margin-top:8px;background:#f8faf7;border:1px solid var(--line);border-radius:8px;white-space:normal}.audit-detail-content p{font-size:10px;line-height:1.5;margin:0 0 8px}.audit-detail-content strong{font-size:9px}.audit-detail-content pre{max-height:230px;overflow:auto;white-space:pre-wrap;overflow-wrap:anywhere;background:#eef2eb;padding:9px;border-radius:6px;font-size:9px}.audit-user-agent{overflow-wrap:anywhere;color:var(--muted)}.audit-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:0 16px}.audit-pagination>span{font-size:10px;color:var(--muted)}.audit-pagination .pagination{margin:0;flex-wrap:wrap}.audit-integrity-note{display:flex;gap:12px;padding:15px 17px;margin-top:15px;background:#f3f7f0;border:1px solid #dfe9d8;border-radius:12px}.audit-integrity-note>span{font-size:19px}.audit-integrity-note strong{font-size:11px}.audit-integrity-note p{font-size:10px;color:var(--muted);line-height:1.6;margin:4px 0 0}

        /* Overview responsive refinement */
        .overview-welcome{min-width:0}
        .overview-welcome>div:first-child{min-width:0}
        .overview-welcome h1{font-size:clamp(1.55rem,2.2vw,2rem);line-height:1.2;letter-spacing:-.035em}
        .overview-welcome p{font-size:clamp(.8rem,1vw,.9rem);line-height:1.55;margin:7px 0 0}
        .overview-date{flex:0 0 auto;padding:10px 13px;border:1px solid var(--line);border-radius:11px;background:#fff}
        .overview-date strong{font-size:clamp(.8rem,1vw,.95rem)}
        .overview-season-banner{min-width:0}
        .overview-season-banner>a{display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:9px 12px;border-radius:9px;background:#fff;border:1px solid #d6e2ce;font-size:12px;font-weight:750;white-space:nowrap}
        .overview-season-banner>a:hover{background:#f7faf5;text-decoration:none}
        .overview-stat{position:relative;min-width:0;min-height:142px;padding:17px;grid-template-columns:1fr auto;grid-template-rows:auto auto 1fr;align-items:start;transition:border-color .16s ease,transform .16s ease,box-shadow .16s ease}
        .overview-stat:hover{transform:translateY(-2px);box-shadow:0 7px 18px rgba(31,52,25,.07)}
        .overview-stat .stat-icon{grid-column:2;grid-row:1/3;width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:#f0f4ed;font-size:18px}
        .overview-stat .stat-label{grid-column:1;grid-row:1;align-self:center;font-size:10px}
        .overview-stat>strong{grid-column:1/-1;grid-row:2;font-size:clamp(1.65rem,2.4vw,2rem);line-height:1.2;font-variant-numeric:tabular-nums}
        .overview-stat>small{grid-column:1/-1;grid-row:3;align-self:end;font-size:11px;line-height:1.4;letter-spacing:0;font-weight:500}
        .overview-stat:focus-visible,.overview-resource:focus-visible,.attention-item:focus-visible,.overview-season-banner>a:focus-visible{outline:3px solid #8aaa70;outline-offset:3px}
        .overview-progress{padding:19px}
        .overview-progress-heading>div{min-width:0}
        .overview-progress-heading>div>strong{font-size:14px}
        .overview-progress-heading p{font-size:11px;line-height:1.5}
        .overview-percent{font-variant-numeric:tabular-nums;white-space:nowrap}
        .overview-progress-track{height:10px}
        .overview-resource{min-width:0;min-height:112px;padding:16px}
        .overview-resource span:nth-child(2){min-width:0}
        .overview-resource small{font-size:9px;line-height:1.35}
        .overview-resource strong{font-size:25px;line-height:1.15;font-variant-numeric:tabular-nums}
        .overview-resource em{font-size:11px;line-height:1.4}
        .overview-panel,.overview-attention,.overview-audit{min-width:0;padding:19px}
        .overview-panel-heading>div{min-width:0}
        .overview-panel-heading h2{line-height:1.3}
        .overview-panel-heading p{line-height:1.45}
        .overview-bar-row{grid-template-columns:minmax(54px,70px) minmax(40px,1fr) 28px;gap:9px;font-size:11px}
        .overview-bar-row>span{white-space:nowrap}
        .overview-bar-row>strong{text-align:right;font-variant-numeric:tabular-nums}
        .overview-template-row>div:first-child{gap:12px;line-height:1.4}
        .overview-template-row>div:first-child span{min-width:0;overflow-wrap:anywhere}
        .overview-template-row>div:first-child strong{flex:0 0 auto;font-variant-numeric:tabular-nums}
        .attention-item{min-width:0;min-height:56px}
        .attention-copy{min-width:0}
        .attention-copy strong,.attention-copy small{overflow-wrap:anywhere}
        .overview-audit .table-wrap{border:1px solid var(--line);border-radius:9px}
        .overview-audit table{min-width:720px}
        .overview-audit th,.overview-audit td{padding:11px 12px;line-height:1.45}
        .overview-audit td{overflow-wrap:anywhere}
        .overview-audit td:last-child{white-space:nowrap}
        @media(max-width:1100px){
            .overview-resource-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .overview-resource-grid>.overview-resource:last-child:nth-child(odd){grid-column:1/-1}
        }
        @media(max-width:700px){
            .overview-welcome{align-items:stretch;gap:12px;margin-bottom:17px}
            .overview-welcome h1{font-size:clamp(1.45rem,6vw,1.8rem)}
            .overview-date{display:flex;align-items:center;justify-content:space-between;text-align:left;padding:10px 12px}
            .overview-date span,.overview-date strong{font-size:12px}
            .overview-season-banner{display:grid;grid-template-columns:auto minmax(0,1fr);gap:10px 12px;padding:15px;margin-bottom:20px}
            .season-banner-icon{font-size:25px;grid-row:1}
            .season-banner-copy{grid-column:2;min-width:0}
            .season-banner-copy strong{font-size:18px}
            .season-banner-copy small{font-size:11px;line-height:1.4}
            .overview-season-banner>a{grid-column:1/-1;justify-content:center;width:100%;white-space:normal}
            .overview-section-heading{align-items:flex-start;flex-wrap:wrap;margin:20px 0 10px}
            .overview-section-heading>div{min-width:0}
            .overview-section-heading h2{font-size:15px}
            .overview-section-heading p{font-size:11px;line-height:1.45}
            .overview-section-heading>a{font-size:11px;white-space:nowrap}
            .overview-activity-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .overview-stat{min-height:132px;padding:13px;gap:7px}
            .overview-stat .stat-icon{width:32px;height:32px}
            .overview-stat .stat-label{font-size:9px}
            .overview-stat>strong{font-size:26px}
            .overview-stat>small{font-size:10px}
            .overview-progress{padding:15px;margin-top:10px}
            .overview-progress-heading{align-items:flex-start}
            .overview-progress-heading>div>strong{font-size:13px}
            .overview-progress-heading p{max-width:250px;font-size:10px}
            .overview-percent{font-size:20px}
            .overview-resource-grid,.overview-lower-grid{grid-template-columns:minmax(0,1fr);gap:10px}
            .overview-resource-grid>.overview-resource:last-child:nth-child(odd){grid-column:auto}
            .overview-resource{min-height:94px;padding:14px}
            .overview-panel,.overview-attention,.overview-audit{padding:15px}
            .overview-panel-heading{align-items:flex-start;gap:8px}
            .overview-panel-heading h2{font-size:15px}
            .overview-panel-heading p{font-size:10px}
            .overview-panel-heading>a{font-size:10px;white-space:nowrap}
            .overview-bar-row{grid-template-columns:54px minmax(30px,1fr) 24px;gap:7px;font-size:10px}
            .attention-item{align-items:flex-start;gap:9px;padding:12px 0}
            .attention-mark{flex:0 0 25px}
            .attention-item>b{align-self:center;white-space:nowrap}
            .overview-audit .overview-panel-heading{flex-direction:column}
            .overview-audit .overview-panel-heading>a{white-space:normal}
        }
        @media(max-width:380px){
            .page-shell{padding-right:11px;padding-left:11px}
            .overview-activity-grid{gap:7px}
            .overview-stat{padding:11px;min-height:126px}
            .overview-stat .stat-label{font-size:8px;letter-spacing:.03em}
            .overview-stat>strong{font-size:24px}
            .overview-stat>small{font-size:9px}
            .overview-resource{grid-template-columns:28px minmax(0,1fr) auto;gap:9px;padding:12px}
            .resource-icon{font-size:17px}
            .overview-date span,.overview-date strong{font-size:11px}
        }
        @media(prefers-reduced-motion:reduce){
            .overview-stat{transition:none}
            .overview-stat:hover{transform:none}
        }

        /* Field Activity Summary responsive design */
        .summary-page-heading{align-items:center}
        .summary-eyebrow{display:inline-block;margin-bottom:5px;color:var(--green-2);font-size:9px;font-weight:850;letter-spacing:.13em}
        .summary-page-heading h1{font-size:clamp(1.55rem,2.2vw,2rem);line-height:1.2;letter-spacing:-.035em}
        .summary-page-heading p{font-size:12px;line-height:1.55}
        .summary-season-strip{display:flex;align-items:center;gap:15px;padding:17px 20px;margin-bottom:16px;border:1px solid #dbe6d3;border-radius:14px;background:#eaf1e4;min-width:0}
        .summary-season-icon{display:grid;place-items:center;width:44px;height:44px;flex:0 0 44px;border-radius:12px;background:#fff;font-size:24px}
        .summary-season-copy{display:grid;gap:4px;min-width:0;flex:1}
        .summary-season-copy small{font-size:9px;letter-spacing:.1em;font-weight:850;color:#60794c}
        .summary-season-copy strong{font-size:clamp(1rem,1.8vw,1.25rem);color:var(--green)}
        .summary-season-copy span{font-size:11px;color:#607052}
        .summary-season-fields{display:grid;gap:2px;text-align:right;flex:0 0 auto}
        .summary-season-fields strong{font-size:25px;line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .summary-season-fields span{font-size:10px;color:var(--muted)}
        .visual-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:11px;margin:16px 0}
        .visual-kpi{display:flex;align-items:flex-start;gap:11px;min-width:0;min-height:112px;padding:15px;border:1px solid var(--line);border-radius:12px;background:#fff}
        .kpi-symbol{display:grid;place-items:center;flex:0 0 30px;width:30px;height:30px;border-radius:9px;background:#f0f4ed;color:var(--green);font-size:15px;font-weight:900}
        .visual-kpi>div{display:grid;gap:3px;min-width:0}
        .visual-kpi small{font-size:9px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
        .visual-kpi strong{font-size:clamp(1.4rem,2vw,1.8rem);line-height:1.15;color:#29382a;font-variant-numeric:tabular-nums}
        .visual-kpi em{font-size:10px;line-height:1.4;font-style:normal;color:var(--muted)}
        .kpi-overdue .kpi-symbol{background:#faecea;color:#a44338}
        .kpi-today .kpi-symbol{background:#fff4df;color:#98631e}
        .kpi-upcoming .kpi-symbol{background:#eaf3fb;color:#35658b}
        .kpi-done .kpi-symbol{background:#e8f4e9;color:#347347}
        .visual-progress{padding:18px;margin-bottom:16px}
        .visual-progress-top{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .visual-progress-top>div{display:grid;gap:5px;min-width:0}
        .visual-progress-top strong{font-size:13px}
        .visual-progress-top span{font-size:10px;color:var(--muted);line-height:1.45}
        .visual-progress-top>b{font-size:23px;color:var(--green);white-space:nowrap;font-variant-numeric:tabular-nums}
        .visual-progress-track{height:10px;margin-top:13px;border-radius:99px;overflow:hidden;background:#edf1ea}
        .visual-progress-track span{display:block;height:100%;border-radius:99px;background:#67904e}
        .calendar-card{overflow:hidden}
        .calendar-toolbar{padding:18px;border-bottom:1px solid var(--line)}
        .month-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:16px}
        .month-heading>div:first-child{min-width:0}
        .month-heading small{font-size:9px;letter-spacing:.1em;font-weight:850;color:var(--green-2)}
        .month-heading h2{margin:4px 0 0;font-size:clamp(1.25rem,2vw,1.6rem);line-height:1.2;color:#29382a}
        .month-arrows{display:flex;align-items:center;gap:6px;flex:0 0 auto}
        .month-arrows a{display:grid;place-items:center;min-width:36px;height:36px;padding:0 10px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--green);font-size:18px;font-weight:800}
        .month-arrows a:hover{background:#f2f6ef;text-decoration:none}
        .month-arrow-disabled{display:grid;place-items:center;min-width:36px;height:36px;padding:0 10px;border:1px solid #edf0eb;border-radius:8px;color:#b6beb2;font-size:18px;font-weight:800;background:#f8faf7}
        .month-arrows .today-link{font-size:11px}
        .calendar-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;align-items:end}
        .calendar-filters select,.calendar-filters input{min-width:0;min-height:39px;font-size:11px}
        .calendar-filters button,.calendar-filters .button{min-height:39px}
        .calendar-legend{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 18px;border-bottom:1px solid var(--line);background:#fbfcfa}
        .calendar-legend>span{display:inline-flex;align-items:center;gap:6px;font-size:10px;color:#53604f;white-space:nowrap}
        .legend-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#8a9a80}
        .dot-overdue{background:#b34e42}.dot-today{background:#d49a36}.dot-upcoming{background:#4d86a8}.dot-done{background:#57915e}
        .calendar-legend .legend-note{margin-left:auto;color:var(--muted);font-size:9px;white-space:normal}
        .calendar-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;padding:12px;background:#f7f9f6}
        .calendar-weekday{padding:7px 4px;text-align:center;color:#65745f;font-size:9px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
        .calendar-day{display:flex;flex-direction:column;min-width:0;min-height:150px;padding:8px;border:1px solid #e3e9e0;border-radius:9px;background:#fff;overflow:hidden}
        .calendar-day.outside-month{background:#f1f3f0;opacity:.62}
        .calendar-day.calendar-today{border:2px solid #73965d;padding:7px;background:#fbfdf9}
        .calendar-day.has-pending{border-top:3px solid #d49a36;padding-top:6px}
        .calendar-day-top{display:flex;align-items:center;gap:5px;min-width:0;margin-bottom:7px}
        .calendar-day-number{font-size:13px;font-weight:850;color:#29382a;font-variant-numeric:tabular-nums}
        .calendar-day-weekday{font-size:9px;color:var(--muted)}
        .today-badge{padding:3px 5px;border-radius:99px;background:#e8f2e3;color:#416b32;font-size:7px;font-weight:900}
        .day-total{margin-left:auto;display:grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:850}
        .calendar-markers{display:grid;gap:4px;min-width:0}
        .activity-marker{display:flex;align-items:flex-start;gap:5px;min-width:0;padding:5px 6px;border-radius:6px;color:#354332;background:#f1f4ef;text-decoration:none;overflow:hidden}
        .activity-marker:hover{text-decoration:none;filter:brightness(.97)}
        .marker-status{flex:0 0 12px;font-size:10px;font-weight:900;text-align:center}
        .marker-text{display:grid;gap:2px;min-width:0}
        .marker-text strong,.marker-text small,.marker-text em{display:block;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .marker-text strong{font-size:9px;line-height:1.3}
        .marker-text small{font-size:8px;color:#64715f}
        .marker-text em{font-size:8px;color:#6f786c;font-style:normal}
        .marker-overdue{background:#fbefed;color:#9e4037}.marker-today{background:#fff5e4;color:#8a5c19}.marker-upcoming{background:#edf4f8;color:#3c6b88}.marker-done{background:#edf5ec;color:#3d7043}
        .more-markers{padding:2px 5px;color:var(--muted);font-size:8px;font-weight:800}
        .quiet-day{flex:1;min-height:25px}
        .day-footer{display:flex;gap:5px;flex-wrap:wrap;margin-top:auto;padding-top:7px}
        .day-footer span{font-size:8px;font-weight:750}
        .footer-pending{color:#98631e}.footer-done{color:#347347}
        .calendar-mobile-agenda{display:none}
        .calendar-bottom{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;background:var(--line);border-top:1px solid var(--line)}
        .calendar-bottom>div{display:grid;gap:4px;padding:14px 16px;background:#fff;min-width:0}
        .calendar-bottom strong{font-size:21px;line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .calendar-bottom span{font-size:9px;line-height:1.4;color:var(--muted)}
        @media(max-width:1150px){
            .visual-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
            .calendar-filters{grid-template-columns:repeat(3,minmax(0,1fr))}
            .calendar-day{min-height:135px;padding:6px}
            .activity-marker{padding:4px}
        }
        @media(max-width:820px){
            .summary-page-heading{align-items:stretch;flex-direction:column;gap:12px}
            .summary-page-heading>.button{width:100%}
            .summary-season-strip{gap:11px;padding:13px}
            .summary-season-icon{width:38px;height:38px;flex-basis:38px;font-size:21px}
            .summary-season-fields strong{font-size:21px}
            .visual-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .visual-kpi{min-height:94px;padding:11px;gap:8px}
            .kpi-symbol{width:27px;height:27px;flex-basis:27px;font-size:13px}
            .visual-kpi small{font-size:8px}
            .visual-kpi strong{font-size:23px}
            .visual-kpi em{font-size:9px}
            .visual-progress{padding:14px}
            .visual-progress-top strong{font-size:12px}
            .visual-progress-top span{font-size:9px}
            .visual-progress-top>b{font-size:20px}
            .calendar-toolbar{padding:14px}
            .month-heading{align-items:flex-start}
            .calendar-filters{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .calendar-filters input[type=search]{grid-column:1/-1}
            .calendar-filters button,.calendar-filters .button{width:100%}
            .calendar-legend{gap:9px;padding:10px 13px}
            .calendar-legend>span{font-size:9px}
            .calendar-legend .legend-note{width:100%;margin:0}
            .calendar-grid{display:none}
            .calendar-mobile-agenda{display:grid;gap:0;padding:0 14px}
            .agenda-day{padding:14px 0;border-bottom:1px solid var(--line)}
            .agenda-day-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:9px}
            .agenda-day-heading strong{font-size:12px;color:#29382a}
            .agenda-day-heading span{font-size:9px;color:var(--muted);white-space:nowrap}
            .agenda-day-items{display:grid;gap:7px}
            .agenda-activity{display:flex;align-items:center;gap:9px;min-width:0;padding:10px;border:1px solid var(--line);border-left:3px solid #4d86a8;border-radius:9px;background:#fff;color:inherit}
            .agenda-activity:hover{text-decoration:none;background:#fbfcfa}
            .agenda-status{display:grid;place-items:center;flex:0 0 25px;width:25px;height:25px;border-radius:8px;background:#edf4f8;color:#3c6b88;font-size:12px;font-weight:900}
            .agenda-activity-copy{display:grid;gap:3px;min-width:0;flex:1}
            .agenda-activity-copy strong,.agenda-activity-copy small,.agenda-activity-copy em{overflow-wrap:anywhere}
            .agenda-activity-copy strong{font-size:10px;line-height:1.35}
            .agenda-activity-copy small{font-size:9px;color:var(--muted)}
            .agenda-activity-copy em{font-size:9px;color:#697568;font-style:normal}
            .agenda-state{font-size:8px;font-weight:850;white-space:nowrap;color:#53604f}
            .agenda-activity.is-done{border-left-color:#57915e}.agenda-activity.is-done .agenda-status{background:#edf5ec;color:#3d7043}
            .agenda-activity.is-overdue{border-left-color:#b34e42}.agenda-activity.is-overdue .agenda-status{background:#fbefed;color:#9e4037}.agenda-activity.is-overdue .agenda-state{color:#a44338}
            .agenda-activity.is-today{border-left-color:#d49a36}.agenda-activity.is-today .agenda-status{background:#fff5e4;color:#8a5c19}
            .agenda-empty{padding:30px 12px;text-align:center;color:var(--muted);font-size:11px}
            .calendar-bottom{grid-template-columns:repeat(2,minmax(0,1fr))}
            .calendar-bottom>div{padding:12px}
            .calendar-bottom strong{font-size:19px}
        }
        @media(max-width:380px){
            .summary-season-strip{align-items:flex-start;flex-wrap:wrap}
            .summary-season-copy{flex-basis:calc(100% - 55px)}
            .summary-season-fields{width:100%;display:flex;align-items:center;justify-content:space-between;text-align:left;padding-top:9px;border-top:1px solid #d7e2cf}
            .visual-kpi{padding:9px;gap:6px}
            .visual-kpi strong{font-size:21px}
            .month-heading{flex-direction:column}
            .month-arrows{width:100%;justify-content:space-between}
            .calendar-filters{grid-template-columns:1fr}
            .calendar-filters input[type=search]{grid-column:auto}
            .agenda-activity{gap:7px;padding:8px}
            .agenda-state{font-size:7px}
        }
        @media(prefers-reduced-motion:reduce){.agenda-activity{scroll-behavior:auto}}

        /* Field Setups: responsive list, editor and detail layouts */
        .field-page-heading{align-items:center}
        .field-page-heading h1{font-size:clamp(1.55rem,2.2vw,2rem);letter-spacing:-.035em}
        .field-page-heading>.button{white-space:nowrap}
        .field-season-banner{min-width:0}
        .field-season-banner>div:first-child{min-width:0}
        .field-overview-card{min-height:104px}
        .field-overview-card strong{font-size:clamp(1.45rem,2vw,1.8rem);font-variant-numeric:tabular-nums}
        .field-filter-card{min-width:0}
        .field-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr));align-items:end}
        .field-filter-grid>div{min-width:0}
        .field-filter-grid label{font-size:10px;font-weight:800;color:#586653}
        .field-filter-grid input,.field-filter-grid select{min-height:40px}
        .field-filter-actions{flex-wrap:wrap}
        .field-table-card{min-width:0}
        .field-table-heading{padding:17px 17px 0}
        .field-setups-table{min-width:1080px}
        .field-setups-table td{line-height:1.45}
        .field-name-cell strong{display:block;max-width:220px;overflow-wrap:anywhere}
        .field-row-actions{min-width:170px}
        .field-progress-track{min-width:75px}
        .field-form-section,.schedule-section{padding:20px;border:1px solid var(--line);border-radius:12px;background:#fff;margin-bottom:14px;min-width:0}
        .field-form-section-heading{display:flex;align-items:flex-start;gap:12px;margin-bottom:18px}
        .field-form-section-heading>span{display:grid;place-items:center;flex:0 0 30px;width:30px;height:30px;border-radius:9px;background:#edf3e9;color:var(--green);font-size:11px;font-weight:900}
        .field-form-section-heading h2,.schedule-section h2{margin:0 0 4px;font-size:15px;color:#29382a}
        .field-form-section-heading p,.schedule-section>div>p{margin:0;font-size:10px;color:var(--muted);line-height:1.5}
        .field-form-section .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
        .field-form-section .grid>div{min-width:0}
        .field-form-section label,.schedule-section label{display:block;margin-bottom:6px;font-size:10px;font-weight:800;color:#586653}
        .field-form-section input,.field-form-section select,.schedule-section input,.schedule-section textarea{min-height:40px}
        .field-form-section small{display:block;margin-top:5px;font-size:9px;line-height:1.5}
        .field-season-preview{padding:8px 10px;border-radius:7px;background:#f0f5ed;color:#49663b!important}
        .schedule-section{padding:20px}
        .schedule-section>div:first-child{margin-bottom:10px}
        .schedule-section .form-hint{padding:10px 12px;border-radius:8px;background:#f7f9f5;line-height:1.5}
        .schedule-section .table-wrap{border:1px solid var(--line);border-radius:9px}
        .schedule-section table{min-width:900px}
        .schedule-section th,.schedule-section td{padding:9px}
        .schedule-section td input[type=date]{min-width:145px}
        .schedule-section td textarea{min-width:170px;min-height:58px!important}
        .schedule-section td input[type=checkbox]{width:18px;height:18px;min-height:0;accent-color:var(--green)}
        .field-form-footer{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 2px}
        .field-form-footer>p{font-size:10px;line-height:1.5}
        .field-detail-hero{display:flex;align-items:center;justify-content:space-between;gap:22px;padding:21px 23px;margin-bottom:15px;border:1px solid #dbe6d3;border-radius:14px;background:#eaf1e4}
        .field-detail-hero>div:first-child{min-width:0}
        .field-detail-hero h2{margin:5px 0;font-size:clamp(1.2rem,2vw,1.65rem);overflow-wrap:anywhere;color:#29382a}
        .field-detail-hero p{margin:0;color:#64715f;font-size:11px;overflow-wrap:anywhere}
        .field-detail-progress{display:grid;gap:5px;flex:0 0 min(260px,35%);min-width:150px}
        .field-detail-progress>strong{font-size:29px;line-height:1.1;color:var(--green);font-variant-numeric:tabular-nums}
        .field-detail-progress>span{font-size:10px;color:#5d6c56}
        .field-detail-progress .field-progress-track{height:9px}
        .field-detail-hero+.card,.field-detail-hero~.card{padding:17px;margin-bottom:14px;min-width:0}
        .field-detail-hero~.card>.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0}
        .field-detail-hero~.card>.grid>div{min-width:0;padding:12px;border-bottom:1px solid #edf0eb}
        .field-detail-hero~.card>.grid>div strong{font-size:10px;color:#65715f}
        .field-detail-hero~.card>.grid>div p{margin:5px 0 0;font-size:12px;font-weight:650;overflow-wrap:anywhere}
        .schedule-version-pill{display:inline-block;padding:3px 6px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:800}
        .field-detail-hero~.card .table-wrap{border:1px solid var(--line);border-radius:9px}
        .field-detail-hero~.card table{min-width:760px}
        .field-detail-hero~.card th,.field-detail-hero~.card td{padding:10px}
        .field-detail-hero~.card .empty-state{padding:28px}
        @media(max-width:1050px){
            .field-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .field-detail-hero~.card>.grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:700px){
            .field-page-heading{align-items:stretch}
            .field-page-heading>.button{width:100%}
            .field-season-banner{gap:12px;padding:14px}
            .field-season-current{padding-top:10px;border-top:1px solid #d7e2cf;width:100%}
            .field-overview-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .field-overview-card{min-height:88px;padding:11px;gap:8px}
            .field-overview-icon{font-size:16px}
            .field-overview-card strong{font-size:22px}
            .field-overview-card small{font-size:8px}
            .field-overview-card>div>span{font-size:9px}
            .field-filter-card{padding:13px}
            .field-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .field-search-filter{grid-column:1/-1}
            .field-filter-actions{grid-column:1/-1;display:grid;grid-template-columns:1fr 1fr}
            .field-table-heading{align-items:flex-start;flex-direction:column;padding:14px 13px 0}
            .field-table-card .table-wrap{overflow:visible;padding:10px}
            .field-setups-table{display:block;min-width:0}
            .field-setups-table thead{display:none}
            .field-setups-table tbody{display:grid;gap:10px}
            .field-setups-table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0;padding:8px;border:1px solid var(--line);border-radius:10px;background:#fff}
            .field-setups-table tbody tr:has(.empty-state){display:block;border:0}
            .field-setups-table td{display:block;min-width:0;padding:9px 8px;border-bottom:1px solid #f0f2ee;overflow-wrap:anywhere}
            .field-setups-table td::before{display:block;margin-bottom:4px;color:#7a8575;font-size:8px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
            .field-setups-table td:nth-child(1){grid-column:1/-1}
            .field-setups-table td:nth-child(1)::before{content:"Field setup"}
            .field-setups-table td:nth-child(2)::before{content:"Season"}
            .field-setups-table td:nth-child(3)::before{content:"Crop details"}
            .field-setups-table td:nth-child(4)::before{content:"Establishment"}
            .field-setups-table td:nth-child(5){grid-column:1/-1}
            .field-setups-table td:nth-child(5)::before{content:"Assigned personnel"}
            .field-setups-table td:nth-child(6)::before{content:"Activities"}
            .field-setups-table td:nth-child(7){grid-column:1/-1;border-bottom:0}
            .field-setups-table td:nth-child(7)::before{content:"Actions"}
            .field-setups-table .field-name-cell strong{max-width:none;font-size:13px}
            .field-row-actions{min-width:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
            .field-row-actions>*{min-width:0}
            .field-row-actions .button,.field-row-actions button{width:100%;padding:8px 5px;font-size:9px}
            .field-form-section,.schedule-section{padding:14px}
            .field-form-section .grid{grid-template-columns:1fr;gap:12px}
            .field-form-section-heading{gap:9px}
            .field-form-footer{align-items:stretch;flex-direction:column}
            .field-form-footer .actions{display:grid;grid-template-columns:1fr 1fr}
            .field-detail-hero{align-items:stretch;flex-direction:column;padding:16px}
            .field-detail-progress{flex-basis:auto;min-width:0}
            .field-detail-hero~.card{padding:13px}
            .field-detail-hero~.card>.grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:380px){
            .field-overview-cards{grid-template-columns:1fr}
            .field-filter-grid{grid-template-columns:1fr}
            .field-search-filter,.field-filter-actions{grid-column:auto}
            .field-setups-table tbody tr{grid-template-columns:1fr}
            .field-setups-table td:nth-child(n){grid-column:1}
            .field-row-actions{grid-template-columns:repeat(3,minmax(0,1fr))}
            .field-detail-hero~.card>.grid{grid-template-columns:1fr}
            .field-form-footer .actions{grid-template-columns:1fr}
        }
        @media print{
            .field-page-heading>.button,.field-filter-card,.field-row-actions{display:none!important}
            .field-setups-table{min-width:0;font-size:8px}
            .field-setups-table th,.field-setups-table td{padding:5px;white-space:normal}
            .field-detail-hero{break-inside:avoid}
        }

        /* Schedule Templates: library, editor and revision history */
        .schedule-page-heading{align-items:center}
        .schedule-page-heading h1,.schedule-form-heading h1{font-size:clamp(1.55rem,2.2vw,2rem);letter-spacing:-.035em}
        .schedule-page-heading>.button,.schedule-form-heading>.button{white-space:nowrap}
        .schedule-library-banner{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:20px 23px;margin-bottom:15px;border:1px solid #dbe6d3;border-radius:14px;background:#eaf1e4;min-width:0}
        .schedule-library-banner>div:first-child{min-width:0}
        .schedule-library-banner h2{margin:5px 0;font-size:clamp(1.1rem,2vw,1.45rem);color:#29382a}
        .schedule-library-banner p{margin:0;font-size:11px;line-height:1.5;color:#64715f}
        .schedule-library-mark{display:grid;place-items:center;flex:0 0 48px;width:48px;height:48px;border-radius:13px;background:#fff;color:var(--green);font-size:25px}
        .schedule-library-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin:15px 0}
        .schedule-library-stats article{display:grid;gap:5px;min-width:0;min-height:98px;padding:15px;border:1px solid var(--line);border-radius:12px;background:#fff}
        .schedule-library-stats small{font-size:9px;letter-spacing:.07em;font-weight:850;color:#65715f}
        .schedule-library-stats strong{font-size:clamp(1.4rem,2vw,1.8rem);line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .schedule-library-stats span{font-size:10px;color:var(--muted)}
        .schedule-filter-card{padding:17px;margin-bottom:16px;min-width:0}
        .schedule-filter-card .field-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:13px}
        .schedule-filter-card h2{margin:0 0 4px;font-size:14px}
        .schedule-filter-card .field-section-heading p{margin:0;font-size:10px}
        .schedule-filter-grid{display:grid;grid-template-columns:minmax(180px,2fr) repeat(2,minmax(140px,1fr)) auto;gap:10px;align-items:end}
        .schedule-filter-grid>div{min-width:0}
        .schedule-filter-grid label{display:block;margin-bottom:5px;font-size:10px;font-weight:800;color:#586653}
        .schedule-filter-grid input,.schedule-filter-grid select{min-width:0;min-height:39px}
        .schedule-filter-actions{display:flex;gap:7px}
        .schedule-filter-actions>*{white-space:nowrap}
        .schedule-template-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        .schedule-template-card{display:flex;flex-direction:column;min-width:0;padding:16px;border:1px solid var(--line);border-radius:13px;background:#fff}
        .schedule-template-card h2{margin:12px 0 4px;font-size:15px;line-height:1.35;overflow-wrap:anywhere;color:#29382a}
        .schedule-template-card-top{display:flex;align-items:center;justify-content:space-between;gap:7px;flex-wrap:wrap}
        .schedule-method-chip,.schedule-usage-chip{display:inline-flex;align-items:center;max-width:100%;padding:5px 8px;border-radius:99px;background:#edf3e9;color:#49663b;font-size:9px;font-weight:850}
        .schedule-method-chip.is-transplanted{background:#edf3f8;color:#426b88}
        .schedule-usage-chip{background:#f3f4f1;color:#5d6858}
        .schedule-template-id{display:block;margin:0;color:var(--muted);font-size:9px;line-height:1.5;overflow-wrap:anywhere}
        .schedule-template-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin:14px 0;padding:11px 0;border-top:1px solid #edf0eb;border-bottom:1px solid #edf0eb}
        .schedule-template-metrics>div{display:grid;gap:3px;min-width:0}
        .schedule-template-metrics strong{font-size:17px;color:#29382a;font-variant-numeric:tabular-nums}
        .schedule-template-metrics span{font-size:8px;line-height:1.35;color:var(--muted)}
        .schedule-template-preview{display:grid;gap:7px;min-width:0;flex:1}
        .schedule-preview-heading{display:flex;justify-content:space-between;gap:8px;font-size:10px}
        .schedule-preview-heading span{color:var(--muted);font-size:9px}
        .schedule-preview-row{display:flex;align-items:flex-start;gap:8px;min-width:0;font-size:10px;line-height:1.4;color:#465341}
        .schedule-preview-row>span:last-child{min-width:0;overflow-wrap:anywhere}
        .schedule-preview-day{display:inline-grid;place-items:center;flex:0 0 37px;min-height:21px;padding:2px 4px;border-radius:6px;background:#f0f4ed;color:var(--green);font-size:9px;font-weight:850;font-variant-numeric:tabular-nums}
        .schedule-more-activities{margin:0;color:var(--muted);font-size:9px}
        .schedule-template-footer{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-top:15px;padding-top:12px;border-top:1px solid #edf0eb}
        .schedule-template-footer form{margin:0}
        .schedule-template-footer .button,.schedule-template-footer button{min-height:35px;padding:7px 10px;font-size:10px}
        .schedule-protected-note{font-size:9px;color:#65715f}
        .schedule-empty-state{grid-column:1/-1;padding:35px 18px;text-align:center}
        .schedule-empty-state>div{font-size:27px;color:var(--green)}
        .schedule-empty-state h2{margin:8px 0;font-size:15px}
        .schedule-empty-state p{font-size:10px;color:var(--muted)}
        .schedule-form-heading{align-items:center}
        .schedule-impact-notice{display:grid;gap:5px;margin-bottom:14px;padding:13px 15px;border:1px solid #d9e6d2;border-left:4px solid #67904e;border-radius:9px;background:#f2f7ef}
        .schedule-impact-notice strong{font-size:11px;color:#35572b}
        .schedule-impact-notice span{font-size:10px;line-height:1.5;color:#596b50}
        .schedule-editor-form{display:grid;gap:13px;min-width:0}
        .schedule-editor-section,.schedule-history-section{padding:19px;border:1px solid var(--line);border-radius:13px;background:#fff;min-width:0}
        .schedule-editor-section-title{display:flex;align-items:flex-start;gap:11px;margin-bottom:17px}
        .schedule-editor-section-title>span{display:grid;place-items:center;flex:0 0 31px;width:31px;height:31px;border-radius:9px;background:#edf3e9;color:var(--green);font-size:10px;font-weight:900}
        .schedule-editor-section-title h2{margin:0 0 4px;font-size:14px;color:#29382a}
        .schedule-editor-section-title p{margin:0;font-size:10px;line-height:1.5;color:var(--muted)}
        .schedule-editor-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .schedule-editor-fields>div{min-width:0}
        .schedule-editor-fields label,.schedule-change-summary label{display:block;margin-bottom:6px;font-size:10px;font-weight:850;color:#586653}
        .schedule-editor-fields input,.schedule-editor-fields select{min-height:41px;min-width:0}
        .schedule-editor-fields small{display:block;margin-top:6px;font-size:9px;line-height:1.5;color:var(--muted)}
        .schedule-version-meta{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid #edf0eb}
        .schedule-editor-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:12px;padding:12px;border-radius:9px;background:#f7f9f5}
        .schedule-editor-toolbar>div{display:grid;gap:4px;min-width:0}
        .schedule-editor-toolbar strong{font-size:11px;color:#29382a}
        .schedule-editor-toolbar span{font-size:9px;line-height:1.5;color:var(--muted)}
        .schedule-editor-toolbar button{flex:0 0 auto;white-space:nowrap}
        .schedule-editor-list{display:grid;gap:9px}
        .schedule-editor-row{display:grid;grid-template-columns:36px minmax(175px,.8fr) minmax(220px,1.5fr) 34px;align-items:end;gap:10px;padding:11px;border:1px solid #e6ebe2;border-radius:10px;background:#fff;min-width:0}
        .schedule-row-number{display:grid;place-items:center;width:30px;height:30px;margin-bottom:5px;border-radius:8px;background:#f0f4ed;color:#526b45;font-size:10px;font-weight:900}
        .schedule-row-offset,.schedule-row-description{min-width:0}
        .schedule-row-offset label,.schedule-row-description label{display:block;margin-bottom:5px;font-size:9px;font-weight:850;color:#586653}
        .schedule-offset-input{display:flex;align-items:center;gap:6px;min-width:0}
        .schedule-offset-input input,.schedule-row-description input{min-width:0;min-height:38px}
        .schedule-offset-input input{flex:1}
        .offset-unit{flex:0 0 auto;min-width:31px;color:var(--green);font-size:9px;font-weight:900}
        .schedule-remove-row{display:grid;place-items:center;width:32px;height:32px;margin-bottom:3px;border:1px solid #f0d9d6;border-radius:8px;background:#fff7f6;color:#a44338;font-size:20px;line-height:1}
        .schedule-remove-row:disabled{opacity:.35;cursor:not-allowed}
        .schedule-editor-footnote{display:flex;align-items:flex-start;gap:8px;margin-top:12px;padding:10px;border-radius:8px;background:#f7f9f5}
        .schedule-editor-footnote>span{color:#71865e}
        .schedule-editor-footnote p{margin:0;font-size:9px;line-height:1.55;color:#687363}
        .schedule-change-summary{display:grid;gap:5px;margin-top:15px;padding-top:14px;border-top:1px solid #edf0eb}
        .schedule-change-summary textarea{min-height:70px}
        .schedule-change-summary small{font-size:9px;color:var(--muted)}
        .schedule-editor-actions{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:3px 1px 14px}
        .schedule-editor-actions>p{margin:0;font-size:10px;line-height:1.5}
        .schedule-editor-actions>div{display:flex;gap:8px;flex:0 0 auto}
        .schedule-editor-actions button,.schedule-editor-actions .button{white-space:nowrap}
        .schedule-history-section{margin-top:18px}
        .schedule-history-list{display:grid;gap:0}
        .schedule-history-row{display:grid;grid-template-columns:72px minmax(0,1fr) auto;align-items:start;gap:13px;padding:14px 0;border-bottom:1px solid #edf0eb}
        .schedule-history-version{display:grid;gap:5px}
        .schedule-history-version strong{font-size:17px;color:#29382a}
        .schedule-history-version span{display:inline-block;width:max-content;padding:3px 6px;border-radius:99px;background:#eaf3e7;color:#3d7043;font-size:8px;font-weight:850}
        .schedule-history-info{display:grid;gap:4px;min-width:0}
        .schedule-history-info>strong{font-size:11px;overflow-wrap:anywhere}
        .schedule-history-info>span,.schedule-history-info small{font-size:9px;line-height:1.5;color:var(--muted)}
        .schedule-history-info p{margin:2px 0;font-size:10px;line-height:1.5;overflow-wrap:anywhere}
        .schedule-history-row form{margin:0}
        .schedule-history-row button{min-height:34px;padding:6px 10px;font-size:9px}
        .schedule-history-footnote{margin:13px 0 0;padding:10px;border-radius:8px;background:#f7f9f5;font-size:9px;line-height:1.5;color:#687363}
        @media(max-width:1100px){
            .schedule-template-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .schedule-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .schedule-filter-actions{align-self:end}
        }
        @media(max-width:700px){
            .schedule-page-heading,.schedule-form-heading{align-items:stretch;flex-direction:column}
            .schedule-page-heading>.button,.schedule-form-heading>.button{width:100%}
            .schedule-library-banner{padding:15px}
            .schedule-library-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .schedule-library-stats article{min-height:85px;padding:11px}
            .schedule-library-stats strong{font-size:23px}
            .schedule-filter-card{padding:13px}
            .schedule-filter-card .field-section-heading{align-items:flex-start;flex-direction:column}
            .schedule-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .schedule-filter-grid>div:first-child{grid-column:1/-1}
            .schedule-filter-actions>*{flex:1}
            .schedule-template-grid{grid-template-columns:1fr;gap:10px}
            .schedule-template-card{padding:14px}
            .schedule-template-card h2{font-size:14px}
            .schedule-editor-section,.schedule-history-section{padding:14px}
            .schedule-editor-fields{grid-template-columns:1fr;gap:12px}
            .schedule-editor-toolbar{align-items:stretch;flex-direction:column}
            .schedule-editor-toolbar button{width:100%}
            .schedule-editor-row{grid-template-columns:30px minmax(0,1fr) 32px;gap:8px;padding:9px}
            .schedule-row-number{grid-column:1;grid-row:1;width:27px;height:27px}
            .schedule-row-offset{grid-column:2;grid-row:1}
            .schedule-row-description{grid-column:2;grid-row:2}
            .schedule-remove-row{grid-column:3;grid-row:1;align-self:center}
            .schedule-editor-actions{align-items:stretch;flex-direction:column}
            .schedule-editor-actions>div{display:grid;grid-template-columns:1fr 1fr}
            .schedule-history-row{grid-template-columns:55px minmax(0,1fr);gap:9px}
            .schedule-history-row form{grid-column:2;justify-self:start}
        }
        @media(max-width:380px){
            .schedule-library-stats{grid-template-columns:1fr 1fr}
            .schedule-filter-grid{grid-template-columns:1fr}
            .schedule-filter-grid>div:first-child{grid-column:auto}
            .schedule-filter-actions{display:grid;grid-template-columns:1fr}
            .schedule-template-metrics strong{font-size:15px}
            .schedule-template-footer{align-items:stretch}
            .schedule-template-footer>.button{flex:1}
            .schedule-history-row{grid-template-columns:1fr}
            .schedule-history-row form{grid-column:1}
            .schedule-editor-actions>div{grid-template-columns:1fr}
        }
        @media print{
            .schedule-page-heading>.button,.schedule-filter-card,.schedule-template-footer,.schedule-editor-actions,.schedule-history-row form{display:none!important}
            .schedule-template-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .schedule-template-card,.schedule-history-row{break-inside:avoid}
        }

        /* Division Management: responsive organizational directory */
        .division-page-heading{align-items:center}
        .division-page-heading h1{font-size:clamp(1.55rem,2.2vw,2rem);letter-spacing:-.035em}
        .division-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin:0 0 17px}
        .division-kpis article{display:grid;gap:5px;min-width:0;min-height:98px;padding:15px;border:1px solid var(--line);border-radius:12px;background:#fff}
        .division-kpis article>span{font-size:9px;letter-spacing:.06em;font-weight:850;color:#65715f}
        .division-kpis article>strong{font-size:clamp(1.4rem,2vw,1.8rem);line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .division-kpis article>small{font-size:10px;line-height:1.4}
        .division-create-card{padding:19px;margin-bottom:23px;scroll-margin-top:20px}
        .division-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
        .division-section-heading h2{margin:0 0 4px;font-size:15px;color:#29382a}
        .division-section-heading p{margin:0;font-size:10px;line-height:1.5;color:var(--muted)}
        .division-section-icon{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border-radius:10px;background:#edf3e9;color:var(--green);font-size:19px}
        .division-form{display:grid;grid-template-columns:minmax(180px,1.3fr) minmax(130px,.7fr) minmax(200px,1.5fr) auto;gap:12px;align-items:end}
        .division-form label,.division-filter-form label,.division-edit-form label{display:grid;gap:6px;min-width:0;font-size:10px;font-weight:800;color:#586653}
        .division-form input,.division-form textarea,.division-filter-form input,.division-filter-form select,.division-edit-form input,.division-edit-form textarea{min-width:0;min-height:40px}
        .division-form textarea,.division-edit-form textarea{resize:vertical}
        .division-form label small{font-size:9px;line-height:1.4;font-weight:500}
        .required-mark{color:#a44338}
        .division-form-submit{display:flex;align-items:end}
        .division-form-submit button{min-height:40px;white-space:nowrap}
        .division-list-section{margin-top:20px}
        .division-result-count{flex:0 0 auto;padding:6px 9px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:850}
        .division-filter-form{display:grid;grid-template-columns:minmax(220px,2fr) minmax(150px,1fr) auto;gap:11px;align-items:end;padding:14px;margin:13px 0}
        .division-filter-actions{display:flex;gap:7px}
        .division-filter-actions>*{min-height:40px;white-space:nowrap}
        .division-card-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        .division-card{display:flex;flex-direction:column;min-width:0;padding:16px}
        .division-card-top{display:flex;align-items:center;justify-content:space-between;gap:9px}
        .division-code-mark{display:grid;place-items:center;min-width:40px;height:36px;padding:0 8px;border-radius:9px;background:#edf3e9;color:var(--green);font-size:10px;font-weight:900;letter-spacing:.04em}
        .division-card h3{margin:14px 0 4px;font-size:15px;line-height:1.35;color:#29382a;overflow-wrap:anywhere}
        .division-card-code{margin:0;color:var(--green-2);font-size:9px;font-weight:850;letter-spacing:.04em}
        .division-card-description{min-height:42px;margin:10px 0;color:#65715f;font-size:10px;line-height:1.55;overflow-wrap:anywhere}
        .division-card-staff{display:flex;align-items:baseline;gap:7px;margin-top:auto;padding:12px 0;border-top:1px solid #edf0eb}
        .division-card-staff strong{font-size:22px;color:#29382a;font-variant-numeric:tabular-nums}
        .division-card-staff span{font-size:9px;color:var(--muted)}
        .division-card-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap;padding-top:11px;border-top:1px solid #edf0eb}
        .division-card-actions form{margin:0}
        .division-card-actions button,.division-card-actions summary.button{min-height:34px;padding:7px 9px;font-size:9px;white-space:nowrap}
        .division-edit-details{position:relative}
        .division-edit-details summary{list-style:none;cursor:pointer}
        .division-edit-details summary::-webkit-details-marker{display:none}
        .division-edit-form{display:grid;gap:10px;width:min(330px,calc(100vw - 42px));padding:13px;margin-top:8px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(31,52,25,.12)}
        .division-edit-form button{justify-self:start}
        .division-protected-note{padding:5px 7px;border-radius:7px;background:#f3f4f1;color:#66715f;font-size:8px;font-weight:800}
        .division-empty-state{grid-column:1/-1;padding:38px 18px;text-align:center}
        .division-empty-state>span{font-size:27px}
        .division-empty-state h3{margin:8px 0 4px;font-size:15px}
        .division-empty-state p{margin:0;font-size:10px;color:var(--muted)}
        @media(max-width:1050px){
            .division-card-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .division-form{grid-template-columns:repeat(2,minmax(0,1fr))}
            .division-form-submit{align-self:end}
        }
        @media(max-width:700px){
            .division-page-heading{align-items:stretch;flex-direction:column}
            .division-page-heading>.button{width:100%}
            .division-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .division-kpis article{min-height:84px;padding:11px}
            .division-kpis article>strong{font-size:22px}
            .division-create-card{padding:14px}
            .division-section-heading{align-items:flex-start}
            .division-form{grid-template-columns:1fr;gap:11px}
            .division-form-submit button{width:100%}
            .division-filter-form{grid-template-columns:1fr;padding:12px}
            .division-filter-actions>*{flex:1;justify-content:center}
            .division-card-grid{grid-template-columns:1fr;gap:10px}
            .division-card{padding:14px}
            .division-card-description{min-height:0}
            .division-card-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
            .division-card-actions>*{min-width:0}
            .division-card-actions form button,.division-card-actions>form,.division-card-actions>.division-edit-details{width:100%}
            .division-edit-details summary{width:100%}
            .division-protected-note{justify-self:start}
            .division-edit-form{width:min(330px,calc(100vw - 58px))}
        }
        @media(max-width:380px){
            .division-kpis{grid-template-columns:1fr 1fr}
            .division-card-actions{grid-template-columns:1fr 1fr}
            .division-section-heading p{max-width:240px}
        }
        @media print{
            .division-page-heading>.button,.division-create-card,.division-filter-form,.division-card-actions{display:none!important}
            .division-card-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .division-card{break-inside:avoid;box-shadow:none}
        }

        /* User Management and staff accountability responsive refinements */
        .user-management-heading{align-items:center}
        .user-management-heading h1{font-size:clamp(1.55rem,2.2vw,2rem);letter-spacing:-.035em}
        .user-heading-actions{align-items:center;flex-wrap:wrap}
        .user-role-overview{grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;margin:16px 0}
        .user-total-card{min-width:0;min-height:105px;padding:15px;transition:border-color .15s,background .15s}
        .user-total-card span{font-size:10px;letter-spacing:.02em}
        .user-total-card strong{font-size:clamp(1.35rem,2vw,1.7rem);font-variant-numeric:tabular-nums}
        .user-total-card small{font-size:9px;line-height:1.45}
        .user-filter-bar{grid-template-columns:minmax(190px,2fr) repeat(3,minmax(130px,1fr)) auto;gap:10px;padding:15px}
        .user-filter-bar label{min-width:0}
        .user-filter-bar input,.user-filter-bar select{min-width:0;min-height:40px}
        .user-filter-actions{align-items:end}
        .user-filter-actions>*{min-height:40px;white-space:nowrap}
        .user-table-card{min-width:0}
        .user-table-heading{padding:16px 17px 12px}
        .user-management-table{min-width:1020px}
        .user-management-table td:first-child{min-width:150px}
        .user-management-table td:nth-child(2){min-width:175px}
        .user-management-table td:last-child{min-width:180px}
        .user-mobile-directory{display:none}
        .user-mobile-card{display:grid;gap:12px;min-width:0;padding:14px;border:1px solid var(--line);border-radius:12px;background:#fff}
        .user-mobile-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;min-width:0}
        .user-mobile-identity{display:grid;gap:4px;min-width:0}
        .user-mobile-identity strong{font-size:13px;line-height:1.35;overflow-wrap:anywhere}
        .user-mobile-identity span{font-size:10px;color:var(--muted);overflow-wrap:anywhere}
        .user-mobile-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:10px;color:var(--muted)}
        .user-mobile-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;padding:10px 0;border-top:1px solid #edf0eb;border-bottom:1px solid #edf0eb}
        .user-mobile-stats>div{display:grid;gap:3px;min-width:0}
        .user-mobile-stats strong{font-size:18px;color:#29382a;font-variant-numeric:tabular-nums}
        .user-mobile-stats span{font-size:9px;color:var(--muted);overflow-wrap:anywhere}
        .user-mobile-login{display:grid;gap:4px}
        .user-mobile-login span{font-size:9px;color:var(--muted);font-weight:800;text-transform:uppercase;letter-spacing:.04em}
        .user-mobile-login strong{font-size:10px;line-height:1.4}
        .user-mobile-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}
        .user-mobile-actions>*{min-width:0}
        .user-mobile-actions form{margin:0}
        .user-mobile-actions button,.user-mobile-actions .button{width:100%;min-height:38px;font-size:10px}
        .user-mobile-empty{padding:24px;text-align:center;font-size:11px;color:var(--muted)}
        .user-role-reference{margin-top:24px}
        .user-role-reference>p{font-size:10px;line-height:1.5}
        .user-role-reference-grid{grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
        .user-role-reference-grid article{min-width:0;padding:13px}
        .user-role-reference-grid article strong{font-size:11px}
        .user-role-reference-grid p{margin-bottom:0;line-height:1.5}
        .user-account-form{display:grid;gap:14px;padding:20px}
        .user-account-form>.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .user-account-form>.grid>div{min-width:0}
        .user-account-form label{display:block;margin-bottom:6px;font-size:10px;font-weight:850;color:#586653}
        .user-account-form input,.user-account-form select{min-height:41px;min-width:0}
        .user-edit-context{display:grid;gap:4px;padding:12px;border-radius:9px;background:#f4f7f1}
        .user-edit-context strong{font-size:11px}
        .user-edit-context span{font-size:9px;color:var(--muted)}
        .user-lifecycle-section{padding:19px;margin-top:14px}
        .user-lifecycle-section h2{margin:0 0 6px;font-size:15px}
        .user-lifecycle-section>p{font-size:10px;line-height:1.55}
        .user-lifecycle-section form{display:grid;gap:10px;max-width:620px}
        .user-lifecycle-section form label{font-size:10px;font-weight:800}
        .user-lifecycle-section form input,.user-lifecycle-section form select{min-height:41px}
        .user-lifecycle-status{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:12px 0}
        .user-lifecycle-status small{font-size:9px}
        .user-assignment-counts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:13px 0}
        .user-assignment-counts span{display:grid;gap:4px;padding:10px;border:1px solid #edf0eb;border-radius:9px;font-size:9px;color:var(--muted)}
        .user-assignment-counts strong{font-size:19px;color:#29382a}
        .accountability-heading{align-items:center}
        .accountability-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin:16px 0 20px}
        .accountability-kpis article{display:grid;gap:5px;min-width:0;padding:15px;border:1px solid var(--line);border-radius:12px;background:#fff}
        .accountability-kpis article small{font-size:9px;font-weight:850;letter-spacing:.06em}
        .accountability-kpis article strong{font-size:clamp(1.35rem,2vw,1.7rem);font-variant-numeric:tabular-nums}
        .accountability-kpis article span{font-size:9px;line-height:1.45;color:var(--muted)}
        .accountability-section{margin-top:22px;min-width:0}
        .accountability-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
        .accountability-section-heading h2{margin:0 0 4px;font-size:16px}
        .accountability-section-heading p{margin:0;font-size:10px;line-height:1.5}
        .accountability-filters{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto auto;gap:10px;align-items:end;padding:14px;margin:12px 0}
        .accountability-filters label{display:grid;gap:6px;min-width:0;font-size:10px;font-weight:800;color:var(--muted)}
        .accountability-filters input,.accountability-filters select{min-width:0;min-height:40px}
        .accountability-filters button,.accountability-filters .button{min-height:40px;white-space:nowrap}
        .accountability-table{min-width:850px}
        .accountability-note{padding:12px 15px;margin:0;font-size:9px;line-height:1.55;color:var(--muted)}
        .accountability-pagination{padding:8px 14px}
        .accountability-event{display:inline-block;padding:4px 7px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:9px;font-weight:800}
        .accountability-overdue{color:#a44338;font-weight:850}
        .performance-heading{align-items:center}
        .performance-filters{grid-template-columns:repeat(4,minmax(0,1fr)) auto;gap:10px;padding:15px}
        .performance-filters label{min-width:0}
        .performance-filters input,.performance-filters select{min-width:0;min-height:40px}
        .performance-filter-actions{align-items:end}
        .performance-filter-actions>*{min-height:40px;white-space:nowrap}
        .performance-section-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:12px}
        .performance-section-heading>div{min-width:0}
        .performance-table{min-width:1150px}
        .performance-trends{min-width:0}
        @media(max-width:1200px){
            .user-filter-bar{grid-template-columns:repeat(2,minmax(0,1fr))}
            .accountability-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
            .performance-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:700px){
            .user-management-heading{align-items:stretch;flex-direction:column}
            .user-heading-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}
            .user-heading-actions>*{min-width:0;white-space:normal;text-align:center}
            .user-role-overview{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .user-total-card{min-height:88px;padding:11px}
            .user-total-card strong{font-size:22px}
            .user-total-card small{font-size:8px}
            .user-filter-bar{grid-template-columns:1fr;padding:12px}
            .user-filter-actions>*{flex:1}
            .user-table-heading{padding:13px}
            .user-table-card>.table-wrap{display:none}
            .user-mobile-directory{display:grid;gap:9px;padding:0 10px 10px}
            .user-role-reference-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .user-account-form{padding:14px}
            .user-account-form>.grid{grid-template-columns:1fr;gap:12px}
            .user-lifecycle-section{padding:14px}
            .user-assignment-counts{grid-template-columns:1fr}
            .accountability-heading{align-items:stretch;flex-direction:column}
            .accountability-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .accountability-kpis article{padding:11px}
            .accountability-kpis article strong{font-size:22px}
            .accountability-section-heading{align-items:flex-start;flex-direction:column}
            .accountability-filters{grid-template-columns:repeat(2,minmax(0,1fr));padding:12px}
            .accountability-filters label:first-child{grid-column:1/-1}
            .accountability-filters button,.accountability-filters .button{width:100%;white-space:normal}
            .performance-heading{align-items:stretch;flex-direction:column}
            .performance-filters{grid-template-columns:1fr;padding:12px}
            .performance-filter-actions>*{flex:1}
            .performance-section-heading{align-items:flex-start;flex-direction:column}
            .performance-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
            .performance-kpis article{padding:12px}
            .performance-kpis strong{font-size:22px}
            .performance-progress{padding:14px}
            .performance-progress-heading{align-items:flex-start}
            .performance-trends{padding:12px}
        }
        @media(max-width:380px){
            .user-heading-actions{grid-template-columns:1fr}
            .user-role-overview{grid-template-columns:1fr 1fr}
            .user-mobile-actions{grid-template-columns:1fr}
            .user-role-reference-grid{grid-template-columns:1fr}
            .accountability-filters{grid-template-columns:1fr}
            .accountability-filters label:first-child{grid-column:auto}
            .performance-kpis{grid-template-columns:1fr 1fr}
            .performance-trend-chart{gap:8px}
        }
        @media print{
            .user-heading-actions,.user-filter-bar,.user-mobile-directory,.user-table-card>.table-wrap{display:none!important}
            .user-table-card>.table-wrap{display:block!important}
            .accountability-filters,.performance-filters{display:none!important}
            .accountability-table,.performance-table{min-width:0;font-size:8px}
            .accountability-table th,.accountability-table td,.performance-table th,.performance-table td{padding:5px 4px;white-space:normal}
        }

        /* Staff Accountability mobile-first data presentation */
        .accountability-mobile-list{display:none}
        .accountability-mobile-card{display:grid;gap:10px;padding:13px;border:1px solid var(--line);border-radius:11px;background:#fff}
        .accountability-mobile-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;min-width:0}
        .accountability-mobile-card-head>div{display:grid;gap:4px;min-width:0}
        .accountability-mobile-card-head strong{font-size:12px;line-height:1.4;overflow-wrap:anywhere}
        .accountability-mobile-card-head small{font-size:9px;overflow-wrap:anywhere}
        .accountability-mobile-meta{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:9px;color:var(--muted)}
        .accountability-mobile-detail{display:grid;gap:4px}
        .accountability-mobile-detail span{font-size:8px;font-weight:850;letter-spacing:.06em;color:var(--muted);text-transform:uppercase}
        .accountability-mobile-detail strong{font-size:10px;line-height:1.45;overflow-wrap:anywhere}
        .accountability-mobile-responsibilities{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;padding-top:9px;border-top:1px solid #edf0eb}
        .accountability-mobile-responsibilities span{font-size:9px;font-weight:750;color:#53634c}
        .accountability-workload-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
        .accountability-workload-grid>div{display:grid;gap:3px;min-width:0;padding:9px;border-radius:8px;background:#f7f9f5}
        .accountability-workload-grid strong{font-size:17px;font-variant-numeric:tabular-nums;color:#29382a}
        .accountability-workload-grid span{font-size:8px;line-height:1.35;color:var(--muted);overflow-wrap:anywhere}
        .accountability-unique-fields{padding:5px 7px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:8px;font-weight:850;white-space:nowrap}
        .accountability-event-card p{margin:0;font-size:10px;line-height:1.55;overflow-wrap:anywhere}
        .accountability-event-card>small{font-size:9px;overflow-wrap:anywhere}
        .accountability-pagination nav{display:flex;justify-content:center;flex-wrap:wrap;align-items:center;gap:5px}
        .accountability-pagination nav svg{display:inline-block!important;width:14px!important;height:14px!important;max-width:14px!important;max-height:14px!important;vertical-align:middle;flex:none}
        .accountability-pagination nav a,.accountability-pagination nav span[aria-current],.accountability-pagination nav button{display:inline-flex;align-items:center;justify-content:center;min-width:32px;min-height:32px;padding:6px 9px;border:1px solid var(--line);border-radius:7px;background:#fff;color:var(--green);font-size:10px;line-height:1}
        .accountability-pagination nav span[aria-disabled="true"]{display:inline-flex;align-items:center;justify-content:center;min-width:32px;min-height:32px;padding:6px 9px;color:#a0aa9a}
        .accountability-pagination nav [aria-current="page"]{background:#edf4e9;border-color:#cbdcc1;color:#395120;font-weight:850}
        .accountability-note{overflow-wrap:anywhere}
        @media(max-width:700px){
            .accountability-section{margin-top:19px}
            .accountability-section>.card{border-radius:11px}
            .accountability-section>.card>.table-wrap{display:none}
            .accountability-mobile-list{display:grid;gap:8px;padding:10px}
            .accountability-filters{grid-template-columns:1fr}
            .accountability-filters label:first-child{grid-column:auto}
            .accountability-filters button,.accountability-filters .button{width:100%}
            .accountability-workload-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
            .accountability-pagination{overflow-x:auto}
            .accountability-pagination .pagination{justify-content:center;flex-wrap:wrap}
        }
        @media(max-width:380px){
            .accountability-mobile-card{padding:11px}
            .accountability-workload-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .accountability-mobile-responsibilities{grid-template-columns:1fr}
            .accountability-kpis article span{font-size:8px}
        }

        /* Staff Performance: readable mobile report cards and export controls */
        .performance-mobile-list{display:none}
        .performance-mobile-card{display:grid;gap:11px;min-width:0;padding:14px;border:1px solid var(--line);border-radius:11px;background:#fff}
        .performance-mobile-card-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;min-width:0}
        .performance-mobile-card-heading>div{display:grid;gap:4px;min-width:0}
        .performance-mobile-card-heading>strong,.performance-mobile-card-heading>div>strong{font-size:12px;line-height:1.4;overflow-wrap:anywhere}
        .performance-mobile-card-heading small{font-size:9px;color:var(--muted);line-height:1.4}
        .performance-mobile-card-heading>.performance-rate{font-size:15px;white-space:nowrap}
        .performance-mobile-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}
        .performance-mobile-metrics>div{display:grid;gap:4px;min-width:0;padding:9px;border-radius:8px;background:#f6f8f4}
        .performance-mobile-metrics strong{font-size:17px;line-height:1.2;color:#29382a;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .performance-mobile-metrics span{font-size:8px;line-height:1.35;color:var(--muted);overflow-wrap:anywhere}
        .performance-mobile-responsibility{display:flex;gap:7px;flex-wrap:wrap;padding-top:9px;border-top:1px solid #edf0eb}
        .performance-mobile-responsibility span{padding:5px 7px;border-radius:7px;background:#edf3e9;color:#52694a;font-size:8px;font-weight:800}
        .performance-mobile-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
        .performance-mobile-detail-grid>div{display:grid;gap:4px;min-width:0}
        .performance-mobile-detail-grid span{font-size:8px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:850}
        .performance-mobile-detail-grid strong{font-size:10px;line-height:1.4;overflow-wrap:anywhere}
        .performance-activity-name{font-size:11px;line-height:1.45;overflow-wrap:anywhere}
        .performance-actions{align-items:center}
        .performance-trend-chart{scrollbar-width:thin}
        .performance-trend-scope{max-width:100%;white-space:normal;text-align:center}
        .performance-note{overflow-wrap:anywhere}
        @media(max-width:700px){
            .performance-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}
            .performance-actions>*{min-width:0;white-space:normal;text-align:center}
            .performance-kpis article{min-width:0}
            .performance-kpis span{overflow-wrap:anywhere}
            .performance-progress-heading>b{font-size:21px;white-space:nowrap}
            .performance-section-heading{margin:20px 0 10px}
            .performance-section-heading h2{font-size:16px}
            .performance-trend-chart{height:180px;gap:9px;padding-inline:3px}
            .performance-trend-column{min-width:46px}
            .performance-trend-bar-track{height:110px;width:30px}
            .performance-trends{padding:11px}
            .performance-trends>.table-wrap{display:none}
            .performance-mobile-list{display:grid;gap:9px;padding:10px}
            .performance-note{padding:10px 12px;font-size:9px}
        }
        @media(max-width:380px){
            .performance-actions{grid-template-columns:1fr}
            .performance-mobile-card{padding:11px}
            .performance-mobile-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}
            .performance-trend-chart{gap:6px}
            .performance-trend-column{min-width:42px}
            .performance-trend-column>strong{font-size:9px}
        }
        @media print{
            .performance-mobile-list{display:none!important}
            .performance-trends>.table-wrap{display:block!important}
        }


        /* Research Report complete visual system — base styles plus responsive behavior */
        .research-report-heading{align-items:center;margin-bottom:18px}
        .research-report-heading h1{font-size:clamp(1.65rem,2.4vw,2.15rem);line-height:1.15;letter-spacing:-.04em;color:#263526;margin:4px 0 7px}
        .research-report-heading p{max-width:680px;font-size:12px;line-height:1.6;color:var(--muted)}
        .research-report-heading-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .research-report-heading-actions>*{min-height:40px}
        .research-report-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) auto;align-items:end;gap:12px;padding:17px;margin:0 0 16px}
        .research-report-filters label{display:grid;gap:6px;min-width:0;font-size:10px;font-weight:800;color:#586653}
        .research-report-filters input,.research-report-filters select{width:100%;min-width:0;min-height:42px}
        .research-filter-actions{display:flex;align-items:center;gap:7px}
        .research-filter-actions>*{min-height:42px;white-space:nowrap}
        .research-filter-hint{grid-column:1/-1;margin:0;color:var(--muted);font-size:9px;line-height:1.5}
        .research-report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}
        .research-report-kpi{display:grid;align-content:start;gap:7px;min-width:0;min-height:120px;padding:16px;border:1px solid var(--line);border-radius:13px;background:#fff;box-shadow:0 2px 9px rgba(31,52,25,.035)}
        .research-report-kpi small{font-size:9px;letter-spacing:.07em;font-weight:850;color:var(--muted)}
        .research-report-kpi strong{font-size:clamp(1.65rem,2.2vw,2rem);line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .research-report-kpi span{font-size:10px;line-height:1.45;color:var(--muted)}
        .research-timing-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0 0 16px}
        .research-timing-grid article{display:grid;gap:5px;min-width:0;padding:14px 15px;border:1px solid var(--line);border-radius:11px;background:#f8faf7}
        .research-timing-grid strong{font-size:clamp(1.35rem,2vw,1.7rem);line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .research-timing-grid span{font-size:9px;line-height:1.4;color:var(--muted)}
        .research-legacy-note{padding:11px 14px;margin:0 0 15px;border:1px solid #f0dfba;border-radius:9px;background:#fff8e9;color:#795c25;font-size:10px;line-height:1.55}
        .research-overall-progress{padding:19px;margin:0 0 25px}
        .research-progress-header{display:flex;justify-content:space-between;align-items:center;gap:15px}
        .research-progress-header>div{display:grid;gap:5px;min-width:0}
        .research-progress-header strong{font-size:13px;color:#29382a}
        .research-progress-header span{font-size:10px;color:var(--muted);line-height:1.5}
        .research-progress-header>b{font-size:25px;line-height:1;color:var(--green);white-space:nowrap;font-variant-numeric:tabular-nums}
        .research-progress-track{height:10px;margin-top:13px;border-radius:99px;background:#edf1ea;overflow:hidden}
        .research-progress-track span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#72975a,#3f7139)}
        .research-overall-progress>p{margin:10px 0 0;font-size:10px;line-height:1.5;color:var(--muted)}
        .research-section-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin:26px 0 12px}
        .research-section-heading>div{min-width:0}
        .research-section-heading h2{margin:2px 0 5px;font-size:19px;line-height:1.3;color:#29382a;letter-spacing:-.02em}
        .research-section-heading p{margin:0;font-size:11px;line-height:1.5;color:var(--muted)}
        .research-version-card{min-width:0;padding:19px;margin:0 0 13px;overflow:hidden}
        .research-version-top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;min-width:0}
        .research-version-top>div:first-child{display:grid;gap:6px;min-width:0}
        .schedule-version-pill{display:inline-flex;align-items:center;width:max-content;padding:5px 9px;border-radius:99px;background:#edf3e9;color:var(--green);font-size:8px;font-weight:900;letter-spacing:.08em}
        .research-version-top h3{margin:0;font-size:17px;line-height:1.35;color:#29382a;overflow-wrap:anywhere}
        .research-version-top p{margin:0;font-size:10px;line-height:1.5;color:var(--muted);overflow-wrap:anywhere}
        .research-change-summary{font-size:9px;line-height:1.5;color:#65745d;overflow-wrap:anywhere}
        .research-version-score{display:grid;gap:4px;flex:0 0 auto;min-width:86px;text-align:right}
        .research-version-score strong{font-size:27px;line-height:1;color:var(--green);font-variant-numeric:tabular-nums}
        .research-version-score span{font-size:9px;color:var(--muted)}
        .research-version-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin:17px 0 12px}
        .research-version-stats>div{display:grid;gap:4px;min-width:0;padding:12px;border-radius:9px;background:#f7f9f5}
        .research-version-stats strong{font-size:19px;line-height:1.15;color:#29382a;font-variant-numeric:tabular-nums}
        .research-version-stats span{font-size:9px;line-height:1.4;color:var(--muted)}
        .research-timing-inline{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 12px}
        .research-timing-inline span{display:inline-flex;align-items:center;gap:5px;padding:6px 9px;border:1px solid #e9eee5;border-radius:7px;background:#fff;font-size:9px;color:#64705f}
        .research-timing-inline b{color:#29382a;font-size:11px;font-variant-numeric:tabular-nums}
        .research-activity-details{margin-top:12px;border:1px solid #e7ece3;border-radius:10px;overflow:hidden}
        .research-activity-details summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;background:#f8faf7;color:#34452f;font-size:10px;font-weight:850;cursor:pointer;list-style:none}
        .research-activity-details summary::-webkit-details-marker{display:none}
        .research-activity-details summary:after{content:'+';font-size:17px;line-height:1;color:var(--green)}
        .research-activity-details[open] summary:after{content:'−'}
        .research-activity-details summary span{margin-left:auto;color:var(--muted);font-size:9px;font-weight:650}
        .research-table-wrap{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
        .research-table{width:100%;min-width:1050px;border-collapse:collapse;font-size:10px}
        .research-table th{padding:10px 9px;background:#f5f8f3;color:#667360;font-size:8px;letter-spacing:.05em}
        .research-table td{padding:10px 9px;line-height:1.45;white-space:nowrap}
        .research-table td:first-child{white-space:normal;min-width:180px}
        .research-done{color:#347347;font-weight:800}
        .research-pending{color:#98631e;font-weight:800}
        .research-field-tags{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-top:13px;padding-top:12px;border-top:1px solid #edf0eb}
        .research-field-tags>span{font-size:9px;font-weight:800;color:var(--muted)}
        .research-field-tags i{display:inline-block;max-width:100%;padding:5px 8px;border-radius:7px;background:#f1f4ee;color:#52634b;font-size:8px;font-style:normal;overflow-wrap:anywhere}
        .research-empty-state{padding:28px;text-align:center}
        .research-empty-state strong{font-size:13px;color:#34452f}
        .research-empty-state p{margin:7px 0 0;font-size:10px;color:var(--muted)}
        .research-data-note{display:flex;gap:12px;padding:15px 17px;margin-top:17px;border:1px solid #dfe9d8;border-radius:11px;background:#f3f7f0}
        .research-data-note:before{content:'ⓘ';flex:0 0 auto;color:var(--green);font-size:17px;font-weight:800}
        .research-data-note>strong{display:none}
        .research-data-note p{margin:0;color:#62705c;font-size:10px;line-height:1.65;overflow-wrap:anywhere}
        .research-mobile-summary,.research-mobile-activity-list{display:none}
        @media(max-width:1100px){
            .research-report-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
            .research-report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
            .research-timing-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:700px){
            .research-report-heading{align-items:stretch;flex-direction:column;gap:12px}
            .research-report-heading-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}
            .research-report-heading-actions>*{min-width:0;text-align:center;white-space:normal}
            .research-report-filters{grid-template-columns:1fr;padding:13px;gap:10px}
            .research-filter-actions{display:grid;grid-template-columns:1fr 1fr}
            .research-filter-actions>*{width:100%;text-align:center}
            .research-filter-hint{font-size:9px}
            .research-report-kpis{gap:8px;margin:12px 0}
            .research-report-kpi{min-height:108px;padding:12px}
            .research-report-kpi strong{font-size:23px}
            .research-report-kpi small{font-size:8px}
            .research-report-kpi span{font-size:9px}
            .research-timing-grid{gap:8px}
            .research-timing-grid article{padding:12px}
            .research-overall-progress{padding:14px;margin-bottom:21px}
            .research-progress-header{align-items:flex-start;gap:10px}
            .research-progress-header>div{min-width:0}
            .research-progress-header strong{font-size:12px}
            .research-progress-header>b{font-size:22px}
            .research-section-heading{align-items:flex-start;margin:22px 0 10px}
            .research-section-heading h2{font-size:17px}
            .research-version-card{padding:14px}
            .research-version-top{gap:10px}
            .research-version-top h3{font-size:15px}
            .research-version-score{min-width:70px}
            .research-version-score strong{font-size:23px}
            .research-version-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;margin:13px 0 10px}
            .research-version-stats>div{padding:10px}
            .research-version-stats strong{font-size:17px}
            .research-timing-inline{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
            .research-timing-inline span{justify-content:space-between;padding:8px;font-size:9px}
            .research-mobile-summary{display:block;margin:9px 0}
            .research-mobile-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
            .research-mobile-summary-grid>div{display:grid;gap:3px;min-width:0;padding:8px;border:1px solid #edf0eb;border-radius:8px;background:#f8faf7}
            .research-mobile-summary-grid strong{font-size:16px;font-variant-numeric:tabular-nums}
            .research-mobile-summary-grid span{font-size:8px;line-height:1.3;color:var(--muted);overflow-wrap:anywhere}
            .research-activity-details summary{align-items:flex-start;flex-wrap:wrap;padding:11px}
            .research-activity-details summary span{margin-left:0}
            .research-table-wrap{display:none}
            .research-mobile-activity-list{display:grid;gap:8px;padding:10px}
            .research-mobile-activity{display:grid;gap:9px;padding:11px;border:1px solid var(--line);border-radius:9px;background:#fff}
            .research-mobile-activity-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
            .research-mobile-activity-heading strong{font-size:10px;line-height:1.45;overflow-wrap:anywhere}
            .research-mobile-activity-heading>span{font-size:8px;color:var(--muted);white-space:nowrap}
            .research-mobile-activity-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}
            .research-mobile-activity-metrics>div{display:grid;gap:3px;min-width:0;padding:7px 5px;border-radius:6px;background:#f6f8f4}
            .research-mobile-activity-metrics strong{font-size:13px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
            .research-mobile-activity-metrics span{font-size:7px;line-height:1.3;color:var(--muted);overflow-wrap:anywhere}
            .research-mobile-activity-dates{display:grid;gap:4px}
            .research-mobile-activity-dates span{font-size:8px;text-transform:uppercase;letter-spacing:.04em;font-weight:850;color:var(--muted)}
            .research-mobile-activity-dates strong{font-size:9px;line-height:1.4;overflow-wrap:anywhere}
            .research-field-tags{align-items:flex-start}
            .research-data-note{padding:12px}
        }
        @media(max-width:380px){
            .research-report-heading-actions{grid-template-columns:1fr}
            .research-report-kpis,.research-timing-grid{gap:7px}
            .research-report-kpi{min-height:100px;padding:10px}
            .research-report-kpi strong{font-size:20px}
            .research-version-card{padding:11px}
            .research-version-top{flex-direction:column}
            .research-version-score{display:flex;align-items:baseline;gap:6px;text-align:left}
            .research-mobile-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .research-mobile-activity-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media print{
            .site-header,.research-report-heading-actions,.research-report-filters{display:none!important}
            .page-shell{max-width:none;padding:0}
            .research-report-kpis,.research-timing-grid,.research-version-card{break-inside:avoid}
            .research-version-card{box-shadow:none;border-color:#bbb}
            .research-table-wrap{display:block!important;overflow:visible}
            .research-table{min-width:0;width:100%;font-size:7px}
            .research-table th,.research-table td{padding:4px 3px;white-space:normal}
            .research-mobile-summary,.research-mobile-activity-list{display:none!important}
            .research-activity-details{break-inside:auto}
            .research-activity-details[open] .research-table-wrap{display:block!important}
        }


        /* Activity History — audit dashboard */
        .history-page-heading{align-items:center;margin-bottom:18px}
        .history-page-heading>div{min-width:0}
        .history-eyebrow{display:inline-block;margin-bottom:6px;color:#668052;font-size:9px;font-weight:900;letter-spacing:.12em}
        .history-page-heading h1{margin:0 0 7px;color:#29382a;font-size:clamp(1.6rem,2.3vw,2rem);line-height:1.15;letter-spacing:-.035em}
        .history-page-heading p{max-width:700px;margin:0;font-size:11px;line-height:1.65}
        .history-page-heading>.button{flex:0 0 auto}
        .history-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}
        .history-metrics article{display:grid;gap:7px;min-width:0;min-height:116px;padding:16px;border:1px solid var(--line);border-radius:13px;background:#fff;box-shadow:0 2px 9px rgba(31,52,25,.035)}
        .history-metrics article small{font-size:8px;font-weight:900;letter-spacing:.075em;color:var(--muted)}
        .history-metrics article strong{font-size:clamp(1.6rem,2.1vw,2rem);line-height:1.1;color:#29382a;font-variant-numeric:tabular-nums}
        .history-metrics article span{font-size:9px;line-height:1.45;color:var(--muted)}
        .history-filters{padding:17px;margin:0 0 16px}
        .history-filter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
        .history-filter-grid label{display:grid;gap:6px;min-width:0;color:#586653;font-size:9px;font-weight:850}
        .history-filter-grid input,.history-filter-grid select{width:100%;min-width:0;min-height:40px}
        .history-filters>.actions{display:flex;gap:8px;align-items:center;margin-top:13px}
        .history-filters>.actions>*{min-height:39px}
        .table-card{overflow:hidden}
        .history-table-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 18px;border-bottom:1px solid var(--line)}
        .history-table-heading>div{min-width:0}
        .history-table-heading h2{margin:0 0 4px;color:#29382a;font-size:15px}
        .history-table-heading p{margin:0;font-size:9px;line-height:1.5}
        .history-table-heading>.button{flex:0 0 auto;min-height:37px}
        .history-table{width:100%;min-width:980px;border-collapse:collapse}
        .history-table th{padding:11px 10px;background:#f5f8f3;color:#697663;font-size:8px;font-weight:900;letter-spacing:.055em;white-space:nowrap}
        .history-table td{padding:12px 10px;color:#34412f;font-size:9px;line-height:1.5;vertical-align:top}
        .history-table td strong{display:block;color:#29382a;font-size:9px;line-height:1.45;overflow-wrap:anywhere}
        .history-table td small{display:block;margin-top:3px;color:var(--muted);font-size:8px;line-height:1.45;overflow-wrap:anywhere}
        .history-source{display:inline-flex;align-items:center;width:max-content;max-width:100%;padding:5px 8px;border-radius:99px;background:#edf3e9;color:#47633e;font-size:8px;font-weight:850;white-space:normal}
        .history-mobile-list{display:none}
        .history-pagination{margin-top:14px}
        .history-pagination nav{display:flex;justify-content:flex-end}
        @media(max-width:1050px){
            .history-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}
            .history-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:700px){
            .history-page-heading{align-items:stretch;flex-direction:column;gap:12px}
            .history-page-heading>.button{width:100%;text-align:center}
            .history-metrics{gap:8px;margin:12px 0}
            .history-metrics article{min-height:102px;padding:12px}
            .history-metrics article strong{font-size:23px}
            .history-metrics article small{font-size:7px}
            .history-metrics article span{font-size:8px}
            .history-filters{padding:13px}
            .history-filter-grid{grid-template-columns:1fr;gap:10px}
            .history-filters>.actions{display:grid;grid-template-columns:1fr 1fr}
            .history-filters>.actions>*{width:100%;text-align:center}
            .history-table-heading{align-items:flex-start;flex-direction:column;padding:14px}
            .history-table-heading>.button{width:100%;text-align:center}
            .table-card>.table-wrap{display:none}
            .history-mobile-list{display:grid;gap:9px;padding:11px}
            .history-mobile-record{display:grid;gap:11px;min-width:0;padding:13px;border:1px solid var(--line);border-radius:11px;background:#fff}
            .history-mobile-record-top{display:flex;align-items:flex-start;justify-content:space-between;gap:9px;min-width:0}
            .history-mobile-record-top>div{display:grid;gap:4px;min-width:0}
            .history-mobile-record-top>div strong{font-size:11px;line-height:1.4;color:#29382a;overflow-wrap:anywhere}
            .history-mobile-record-top>div span{font-size:9px;line-height:1.4;color:var(--muted);overflow-wrap:anywhere}
            .history-mobile-record-top>.history-source{flex:0 0 auto}
            .history-mobile-person{display:flex;align-items:center;gap:9px;min-width:0;padding-top:9px;border-top:1px solid #edf0eb}
            .history-avatar{display:grid;place-items:center;flex:0 0 32px;width:32px;height:32px;border-radius:50%;background:#eaf1e5;color:#45633b;font-size:12px;font-weight:900}
            .history-mobile-person>div{display:grid;gap:3px;min-width:0}
            .history-mobile-person strong{font-size:9px;color:#29382a;overflow-wrap:anywhere}
            .history-mobile-person small{font-size:8px;color:var(--muted);overflow-wrap:anywhere}
            .history-mobile-change{display:grid;gap:4px}
            .history-mobile-change span,.history-mobile-values small{font-size:8px;font-weight:850;letter-spacing:.04em;text-transform:uppercase;color:var(--muted)}
            .history-mobile-change strong{font-size:9px;line-height:1.45;color:#3e5836;overflow-wrap:anywhere}
            .history-mobile-values{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
            .history-mobile-values>div{display:grid;gap:5px;min-width:0;padding:10px;border-radius:8px;background:#f6f8f4}
            .history-mobile-values strong{font-size:10px;color:#29382a}
            .history-mobile-values span{font-size:8px;line-height:1.4;color:var(--muted);overflow-wrap:anywhere}
            .history-mobile-timestamp{display:flex;justify-content:space-between;gap:8px;padding-top:9px;border-top:1px solid #edf0eb;font-size:8px;color:var(--muted)}
            .history-mobile-timestamp strong{color:#46583f;font-size:8px}
            .history-mobile-empty{padding:22px 12px;text-align:center;color:var(--muted);font-size:10px}
            .history-pagination nav{justify-content:center}
        }
        @media(max-width:380px){
            .history-metrics{gap:7px}
            .history-metrics article{padding:10px;min-height:95px}
            .history-metrics article strong{font-size:20px}
            .history-filters>.actions{grid-template-columns:1fr}
            .history-mobile-record{padding:11px}
            .history-mobile-record-top{flex-direction:column}
            .history-mobile-values{grid-template-columns:1fr 1fr}
        }
        @media print{
            .history-page-heading>.button,.history-filters,.history-table-heading>.button{display:none!important}
            .history-metrics{grid-template-columns:repeat(4,minmax(0,1fr))}
            .table-card>.table-wrap{display:block!important;overflow:visible}
            .history-table{min-width:0;font-size:7px}
            .history-table th,.history-table td{padding:5px 4px}
            .history-mobile-list{display:none!important}
        }

        /* Database & Backups — responsive administration page */
        .database-page{--db-ink:#29382a;--db-muted:#748171;--db-line:#e4eae0;display:grid;gap:18px;min-width:0;color:var(--db-ink)}
        .database-header{display:flex;align-items:flex-end;justify-content:space-between;gap:18px}
        .database-header>div:first-child{min-width:0}
        .database-eyebrow{display:block;color:#69834f;font-size:9px;font-weight:850;letter-spacing:.13em}
        .database-header h1{margin:5px 0 7px;font-size:clamp(25px,2.5vw,34px);line-height:1.12;letter-spacing:-.045em}
        .database-header p{margin:0;color:var(--db-muted);font-size:12px;line-height:1.6}
        .database-header-meta{display:flex;align-items:center;gap:8px;white-space:nowrap;color:#63745d;font-size:10px;font-weight:750}
        .database-live-dot,.database-configured-pill span,.database-integrity span{width:7px;height:7px;border-radius:50%;background:#71985a;flex:none}
        .database-alert{display:flex;gap:10px;align-items:flex-start;padding:12px 15px;border-radius:10px;font-size:11px;line-height:1.5}
        .database-alert-success{border:1px solid #d9e8d1;background:#f1f7ed;color:#426337}
        .database-alert-danger{border:1px solid #efd5d0;background:#fff5f3;color:#994b40}
        .database-alert strong{white-space:nowrap}
        .database-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .database-metric{display:flex;gap:12px;align-items:flex-start;min-width:0;min-height:112px;padding:16px;border:1px solid var(--db-line);border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(31,52,25,.025)}
        .database-metric-symbol{display:grid;place-items:center;flex:0 0 35px;width:35px;height:35px;border-radius:10px;background:#edf3e9;color:#4d6c3e;font-size:10px;font-weight:900;letter-spacing:.03em}
        .database-metric>div{display:grid;gap:5px;min-width:0}
        .database-metric>div>span{color:#697765;font-size:10px;font-weight:750}
        .database-metric strong{font-size:25px;line-height:1.12;letter-spacing:-.03em;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
        .database-metric strong small{font-size:11px;letter-spacing:0}
        .database-metric>div>small{color:var(--db-muted);font-size:9px;line-height:1.4;overflow-wrap:anywhere}
        .database-connection{padding:19px}
        .database-section-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;min-width:0}
        .database-section-heading h2,.database-history-heading h2{margin:4px 0;color:#2e3c2d;font-size:17px;letter-spacing:-.02em}
        .database-section-heading p,.database-history-heading p{margin:0;color:var(--db-muted);font-size:10px;line-height:1.5}
        .database-configured-pill{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border:1px solid #dce9d6;border-radius:99px;background:#f3f8f0;color:#49683c;font-size:9px;font-weight:850;white-space:nowrap}
        .database-detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:18px;padding-top:16px;border-top:1px solid var(--db-line)}
        .database-detail-grid>div{display:grid;gap:5px;min-width:0}
        .database-detail-grid span{color:var(--db-muted);font-size:9px;font-weight:750}
        .database-detail-grid strong{font-size:11px;line-height:1.45;overflow-wrap:anywhere}
        .database-backup-heading{margin:2px 0 -7px}
        .database-create-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
        .database-create-card{display:flex;flex-direction:column;align-items:flex-start;min-width:0;padding:19px;border:1px solid var(--db-line);border-radius:13px;background:#fff}
        .database-create-card-featured{border-color:#d4e2cc;background:linear-gradient(145deg,#fbfdf9,#f5f9f1)}
        .database-create-top{display:flex;align-items:center;justify-content:space-between;width:100%;gap:10px}
        .database-create-icon{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:#edf3e9;color:#4d6c3e;font-size:10px;font-weight:900}
        .database-scope-label{color:#778572;font-size:8px;font-weight:900;letter-spacing:.1em}
        .database-create-card h3{margin:14px 0 7px;font-size:16px;letter-spacing:-.02em}
        .database-create-card>p{margin:0;color:#687564;font-size:10px;line-height:1.65}
        .database-create-card ul{display:grid;gap:7px;margin:13px 0 17px;padding-left:17px;color:#53634f;font-size:10px;line-height:1.5}
        .database-create-card form{width:100%;margin-top:auto}
        .database-primary-button{width:100%;min-height:42px;padding:10px 14px;border:0;border-radius:8px;background:#456536;color:white;font-size:10px;font-weight:850;cursor:pointer}
        .database-primary-button:hover{background:#354f29}
        .database-unavailable-note{width:100%;margin-top:auto;padding:10px;border:1px solid #e8e5d6;border-radius:8px;background:#faf8ef;color:#766b43;font-size:10px;line-height:1.5}
        .database-retention-note{padding:14px 16px;border:1px solid #e3e9dc;border-radius:10px;background:#f7f9f4}
        .database-retention-note strong{display:block;margin-bottom:5px;color:#4b633f;font-size:10px}
        .database-retention-note p{margin:0;color:#6e7a68;font-size:10px;line-height:1.6}
        .database-retention-note .database-warning-line{margin-top:7px;color:#916a37}
        .database-history-card{min-width:0;overflow:hidden}
        .database-history-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:18px 20px;border-bottom:1px solid var(--db-line)}
        .database-history-count{padding:6px 9px;border-radius:99px;background:#f0f4ed;color:#5b7052;font-size:9px;font-weight:850;white-space:nowrap}
        .database-table-scroll{width:100%;overflow-x:auto;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}
        .database-backup-table{width:100%;min-width:1040px;border-collapse:collapse;font-size:10px}
        .database-backup-table th{padding:11px 12px;background:#f7f9f6;color:#788474;font-size:8px;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap;text-align:left}
        .database-backup-table td{padding:12px;border-top:1px solid #edf0eb;vertical-align:middle;line-height:1.45}
        .database-backup-table td>strong,.database-backup-table td>small{display:block}
        .database-backup-table td>strong{font-size:10px}
        .database-backup-table td>small{margin-top:3px;color:var(--db-muted);font-size:9px}
        .database-type-tag{display:inline-flex;padding:5px 7px;border-radius:6px;background:#eff3eb;color:#536a48;font-size:9px;font-weight:800}
        .database-integrity{display:inline-flex;align-items:center;gap:6px;font-size:9px;font-weight:850;white-space:nowrap}
        .database-integrity-good{color:#4e773e}
        .database-integrity-pending{color:#8b713a}
        .database-integrity-pending span{background:#c69a43}
        .database-row-actions{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
        .database-row-actions form{margin:0}
        .database-action-button{display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:6px 8px;border:1px solid #dce5d7;border-radius:7px;background:#fff;color:#4c693e;font-size:9px;font-weight:800;text-decoration:none;white-space:nowrap;cursor:pointer}
        .database-action-button:hover{background:#f1f6ed;text-decoration:none}
        .database-action-danger{border-color:#ecd8d4;color:#a34e42}
        .database-action-danger:hover{background:#fff3f0}
        .database-empty-state{padding:32px 15px!important;text-align:center}
        .database-empty-state strong,.database-empty-state span{display:block}
        .database-empty-state strong{font-size:12px}
        .database-empty-state span{margin-top:5px;color:var(--db-muted);font-size:10px}
        .database-history-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 17px;border-top:1px solid var(--db-line)}
        .database-history-footer>span{color:var(--db-muted);font-size:9px}
        .database-history-footer nav svg{width:14px!important;height:14px!important}
        .database-safety-callout{display:flex;align-items:flex-start;gap:12px;padding:15px 17px;border:1px solid #eee2c9;border-radius:11px;background:#fcf9f1}
        .database-safety-icon{display:grid;place-items:center;flex:0 0 28px;width:28px;height:28px;border-radius:8px;background:#f4ebd6;color:#8c6a2f;font-size:15px;font-weight:900}
        .database-safety-callout strong{display:block;margin:1px 0 4px;color:#765d2d;font-size:10px}
        .database-safety-callout p{margin:0;color:#7c7158;font-size:10px;line-height:1.6}
        .database-page a:focus-visible,.database-page button:focus-visible{outline:3px solid #c7d9b9;outline-offset:3px}
        @media(max-width:1100px){.database-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.database-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){
            .database-page{gap:14px}
            .database-header{align-items:flex-start;flex-direction:column;gap:10px}
            .database-metrics{gap:9px}
            .database-metric{min-height:98px;padding:12px;gap:9px}
            .database-metric-symbol{flex-basis:29px;width:29px;height:29px;font-size:9px}
            .database-metric strong{font-size:21px}
            .database-metric>div>span{font-size:9px}
            .database-metric>div>small{font-size:8px}
            .database-connection{padding:15px}
            .database-section-heading,.database-history-heading{align-items:flex-start;flex-direction:column;gap:9px}
            .database-detail-grid{gap:13px 10px;margin-top:14px;padding-top:13px}
            .database-detail-grid strong{font-size:10px}
            .database-create-grid{grid-template-columns:1fr;gap:10px}
            .database-create-card{padding:16px}
            .database-history-heading{padding:15px}
            .database-table-scroll{overflow:visible}
            .database-backup-table,.database-backup-table tbody{display:block;width:100%;min-width:0}
            .database-backup-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            .database-backup-table tbody tr{display:block;margin:11px;border:1px solid var(--db-line);border-radius:10px;overflow:hidden;background:#fff}
            .database-backup-table tbody tr td{display:grid;grid-template-columns:105px minmax(0,1fr);gap:9px;align-items:center;padding:10px 12px;border-top:1px solid #edf0eb}
            .database-backup-table tbody tr td::before{content:attr(data-label);color:#82907e;font-size:8px;font-weight:850;text-transform:uppercase;letter-spacing:.04em}
            .database-backup-table tbody tr td:last-child{align-items:start}
            .database-row-actions{gap:5px}
            .database-history-footer{align-items:flex-start;flex-direction:column;padding:12px 14px}
            .database-safety-callout{padding:13px}
            .database-alert{flex-direction:column;gap:3px}
        }
        @media(max-width:380px){
            .database-metrics{grid-template-columns:1fr 1fr;gap:7px}
            .database-metric{padding:10px;gap:7px}
            .database-metric strong{font-size:19px}
            .database-detail-grid{grid-template-columns:1fr 1fr}
            .database-backup-table tbody tr td{grid-template-columns:1fr;gap:4px;padding:9px 10px}
            .database-row-actions{display:grid;grid-template-columns:1fr 1fr}
            .database-action-button{width:100%}
        }
        @media print{
            .database-create-grid,.database-retention-note,.database-history-footer{display:none!important}
            .database-metrics{grid-template-columns:repeat(4,minmax(0,1fr))}
            .database-backup-table,.database-backup-table tbody{display:table;width:100%;min-width:0}
            .database-backup-table thead{position:static;width:auto;height:auto;margin:0;overflow:visible;clip:auto;white-space:normal}
            .database-backup-table tbody tr{display:table-row;margin:0;border:0}
            .database-backup-table tbody tr td{display:table-cell;padding:5px;border:0}
            .database-backup-table tbody tr td::before{content:none}
        }

        /* Audit Logs — consolidated page-specific design */
        .audit-page{--audit-ink:#263526;--audit-muted:#738071;--audit-border:#e4eae0;--audit-soft:#f7f9f5;display:grid;gap:18px;min-width:0;color:var(--audit-ink)}
        .audit-page-header{display:flex;align-items:flex-end;justify-content:space-between;gap:22px;min-width:0;margin-bottom:2px}
        .audit-page-intro{min-width:0;max-width:760px}
        .audit-kicker,.audit-section-kicker{display:block;color:#69834f;font-size:9px;font-weight:850;letter-spacing:.13em}
        .audit-page-header h1{margin:5px 0 7px;font-size:clamp(25px,2.5vw,34px);line-height:1.12;letter-spacing:-.045em;color:#263526}
        .audit-page-header p{max-width:650px;margin:0;color:var(--audit-muted);font-size:12px;line-height:1.65}
        .audit-page-actions{display:flex;gap:8px;flex-shrink:0;flex-wrap:wrap}
        .audit-page-actions>*{min-height:40px}
        .audit-overview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .audit-metric{display:flex;align-items:flex-start;gap:13px;min-width:0;min-height:112px;padding:17px;border:1px solid var(--audit-border);border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(31,52,25,.025)}
        .audit-metric-icon{display:grid;place-items:center;flex:0 0 35px;width:35px;height:35px;border-radius:10px;background:#edf3e9;color:#4e713a;font-size:18px;font-weight:800}
        .audit-metric>div{display:grid;gap:4px;min-width:0}
        .audit-metric p{margin:0;color:#667363;font-size:10px;font-weight:750}
        .audit-metric strong{font-size:27px;line-height:1.1;letter-spacing:-.03em;font-variant-numeric:tabular-nums;color:#29382a}
        .audit-metric small{font-size:9px;line-height:1.4;color:var(--audit-muted)}
        .audit-metric-alert .audit-metric-icon{background:#fbefed;color:#a34c3d}
        .audit-metric-alert strong{color:#a34c3d}
        .audit-filter-panel,.audit-records-panel{min-width:0;overflow:hidden}
        .audit-filter-panel{padding:20px}
        .audit-panel-heading,.audit-records-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;min-width:0}
        .audit-panel-heading h2,.audit-records-heading h2{margin:4px 0 4px;font-size:17px;line-height:1.25;letter-spacing:-.02em;color:#29382a}
        .audit-panel-heading p,.audit-records-heading p{margin:0;color:var(--audit-muted);font-size:10px;line-height:1.5}
        .audit-match-pill{padding:7px 10px;border-radius:99px;background:#edf3e9;color:#49683a;font-size:10px;font-weight:800;white-space:nowrap}
        .audit-filter-form{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-top:18px}
        .audit-filter-form label{display:grid;align-content:start;gap:6px;min-width:0;color:#5d6c58;font-size:10px;font-weight:800}
        .audit-filter-form input,.audit-filter-form select{width:100%;min-width:0;height:42px;padding:9px 11px;border:1px solid #dce4d8;border-radius:8px;background:#fff;color:#29382a;font-size:11px}
        .audit-filter-form input:focus,.audit-filter-form select:focus{outline:3px solid #e2ecd9;border-color:#91aa7d}
        .audit-filter-buttons{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap}
        .audit-filter-buttons>*{min-height:42px}
        .audit-records-heading{padding:18px 20px;border-bottom:1px solid var(--audit-border)}
        .audit-readonly-label{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border:1px solid #dce9d6;border-radius:99px;background:#f3f8f0;color:#46663b;font-size:9px;font-weight:850;white-space:nowrap}
        .audit-readonly-label span{width:7px;height:7px;border-radius:50%;background:#67904e}
        .audit-table-scroll{width:100%;overflow-x:auto;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}
        .audit-records-table{width:100%;min-width:1000px;border-collapse:collapse;font-size:11px}
        .audit-records-table th{padding:11px 13px;background:#f7f9f6;color:#778373;font-size:9px;letter-spacing:.055em;font-weight:850;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid var(--audit-border)}
        .audit-records-table td{padding:13px;vertical-align:top;border-bottom:1px solid #edf0eb;line-height:1.45}
        .audit-records-table tbody tr:last-child td{border-bottom:0}
        .audit-records-table tbody tr:hover{background:#fbfcfa}
        .audit-records-table td>strong,.audit-records-table td>small{display:block;overflow-wrap:anywhere}
        .audit-records-table td>strong{font-size:10px;color:#344333;font-weight:750}
        .audit-records-table td>small{margin-top:4px;color:var(--audit-muted);font-size:9px;line-height:1.45}
        .audit-event-category{display:inline-flex;margin-bottom:6px;padding:4px 7px;border-radius:6px;background:#edf3e9;color:#49683a;font-size:8px;font-weight:850}
        .audit-event-name{display:block;font-size:10px;line-height:1.45;overflow-wrap:anywhere}
        .audit-date-cell{white-space:nowrap}
        .audit-event-details summary{display:inline-flex;align-items:center;gap:7px;cursor:pointer;color:#4e713a;font-size:10px;font-weight:850;white-space:nowrap;list-style:none}
        .audit-event-details summary::-webkit-details-marker{display:none}
        .audit-event-details summary span{display:grid;place-items:center;width:17px;height:17px;border-radius:50%;background:#edf3e9;font-size:12px}
        .audit-event-details[open] summary span{transform:rotate(45deg)}
        .audit-event-detail-content{width:min(360px,70vw);min-width:210px;margin-top:9px;padding:12px;border:1px solid var(--audit-border);border-radius:9px;background:#f8faf7;white-space:normal;box-shadow:0 4px 14px rgba(30,45,25,.05)}
        .audit-event-detail-content p{margin:0 0 9px;color:#4e5d4b;font-size:10px;line-height:1.55;overflow-wrap:anywhere}
        .audit-event-detail-content strong{display:block;margin:8px 0 5px;color:#52644d;font-size:9px}
        .audit-event-detail-content pre{max-height:230px;max-width:100%;margin:0;padding:10px;overflow:auto;border-radius:7px;background:#edf1ea;color:#354332;font-size:9px;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere}
        .audit-event-detail-content .audit-agent{color:var(--audit-muted)}
        .audit-empty-state{padding:34px 18px!important;text-align:center!important}
        .audit-empty-state strong,.audit-empty-state span{display:block}
        .audit-empty-state strong{font-size:12px;color:#344333}
        .audit-empty-state span{margin-top:5px;color:var(--audit-muted);font-size:10px}
        .audit-records-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 18px;border-top:1px solid var(--audit-border)}
        .audit-records-footer>span{color:var(--audit-muted);font-size:10px}
        .audit-records-footer .pagination{margin:0;flex-wrap:wrap}
        .audit-records-footer .pagination a,.audit-records-footer .pagination span{font-size:10px}
        /* Keep Laravel paginator chevrons compact; global SVG rules must not enlarge them. */
        .audit-records-footer nav{display:flex;align-items:center;justify-content:flex-end;gap:4px;max-width:100%;font-size:10px}
        .audit-records-footer nav svg{display:inline-block!important;width:14px!important;height:14px!important;max-width:14px!important;max-height:14px!important;vertical-align:middle}
        .audit-records-footer nav a,.audit-records-footer nav span[aria-current],.audit-records-footer nav button{display:inline-flex;align-items:center;justify-content:center;min-width:30px;min-height:30px;padding:5px 8px;border:1px solid var(--audit-border);border-radius:7px;background:#fff;color:#4d663f;font-size:10px;line-height:1}
        .audit-records-footer nav [aria-disabled="true"]{color:#a4ada0;background:#f7f9f6}
        .audit-records-footer nav p{margin:0;color:var(--audit-muted);font-size:9px}
        .audit-records-footer nav>div{display:flex;align-items:center;gap:4px;flex-wrap:wrap}
        .audit-records-footer nav a:hover{background:#edf3e9;text-decoration:none}
        .audit-records-footer nav [aria-current="page"] span{background:#eaf1e4;color:#36552a;font-weight:850}
        @media(max-width:700px){.audit-records-footer nav{justify-content:flex-start;width:100%;overflow-x:auto}.audit-records-footer nav svg{width:13px!important;height:13px!important;max-width:13px!important;max-height:13px!important}}
        .audit-integrity-callout{display:flex;align-items:flex-start;gap:12px;padding:15px 17px;border:1px solid #e0e9da;border-radius:11px;background:#f4f8f1}
        .audit-lock-icon{display:grid;place-items:center;flex:0 0 30px;width:30px;height:30px;border-radius:9px;background:#e5efdf;color:#48683a;font-size:17px}
        .audit-integrity-callout strong{display:block;margin:1px 0 4px;color:#3f5c35;font-size:11px}
        .audit-integrity-callout p{margin:0;color:#6d7b68;font-size:10px;line-height:1.6}
        .audit-page a:focus-visible,.audit-page button:focus-visible,.audit-page summary:focus-visible{outline:3px solid #c7d9b9;outline-offset:3px}
        @media(max-width:1100px){.audit-overview{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-filter-form{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:700px){
            .audit-page{gap:14px}
            .audit-page-header{align-items:stretch;flex-direction:column;gap:13px}
            .audit-page-actions{display:grid;grid-template-columns:1fr 1fr}
            .audit-page-actions>*{width:100%;white-space:normal;text-align:center}
            .audit-overview{gap:9px}
            .audit-metric{min-height:102px;padding:12px;gap:9px}
            .audit-metric-icon{flex-basis:29px;width:29px;height:29px;font-size:15px}
            .audit-metric strong{font-size:23px}
            .audit-metric p{font-size:9px}
            .audit-metric small{font-size:8px}
            .audit-filter-panel{padding:15px}
            .audit-panel-heading,.audit-records-heading{align-items:flex-start;flex-direction:column;gap:9px}
            .audit-filter-form{grid-template-columns:1fr;gap:11px;margin-top:14px}
            .audit-filter-buttons{display:grid;grid-template-columns:1fr 1fr}
            .audit-filter-buttons>*{width:100%}
            .audit-records-heading{padding:15px}
            .audit-table-scroll{overflow:visible}
            .audit-records-table,.audit-records-table tbody{display:block;width:100%;min-width:0}
            .audit-records-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            .audit-records-table tbody tr{display:block;margin:11px;border:1px solid var(--audit-border);border-radius:11px;overflow:hidden;background:#fff;box-shadow:0 2px 7px rgba(31,52,25,.035)}
            .audit-records-table tbody tr:hover{background:#fff}
            .audit-records-table tbody tr td{display:grid;grid-template-columns:104px minmax(0,1fr);gap:10px;align-items:start;padding:10px 12px;border-bottom:1px solid #edf0eb;text-align:left}
            .audit-records-table tbody tr td:last-child{border-bottom:0}
            .audit-records-table tbody tr td::before{content:attr(data-label);color:#82907e;font-size:8px;font-weight:850;letter-spacing:.05em;text-transform:uppercase;line-height:1.5}
            .audit-event-detail-content{width:100%;min-width:0}
            .audit-records-footer{align-items:flex-start;flex-direction:column;padding:12px 14px}
            .audit-records-footer .pagination{padding:0}
        }
        @media(max-width:380px){
            .audit-overview{grid-template-columns:1fr 1fr;gap:7px}
            .audit-metric{padding:10px;gap:7px}
            .audit-metric strong{font-size:21px}
            .audit-page-actions,.audit-filter-buttons{grid-template-columns:1fr}
            .audit-records-table tbody tr td{grid-template-columns:1fr;gap:4px;padding:9px 10px}
        }
        @media print{
            .audit-page-actions,.audit-filter-panel,.audit-records-footer{display:none!important}
            .audit-page{display:block}
            .audit-overview{grid-template-columns:repeat(4,minmax(0,1fr));margin:12px 0}
            .audit-records-table{display:table!important;min-width:0;font-size:8px}
            .audit-records-table thead{position:static;width:auto;height:auto;margin:0;overflow:visible;clip:auto;white-space:normal}
            .audit-records-table tbody{display:table-row-group}
            .audit-records-table tbody tr{display:table-row;margin:0;border:0;box-shadow:none}
            .audit-records-table tbody tr td{display:table-cell;padding:5px;border:0}
            .audit-records-table tbody tr td::before{content:none}
            .audit-event-details summary{display:none}
            .audit-event-details .audit-event-detail-content{display:block;width:auto;max-height:none;margin:0;padding:4px;border:0;box-shadow:none}
            .audit-integrity-callout{break-inside:avoid}
        }

        /* Audit Logs responsive refinement */
        .audit-heading{gap:18px;align-items:flex-start}
        .audit-heading>div:first-child{min-width:0;max-width:760px}
        .audit-heading h1{margin-bottom:6px}
        .audit-heading p{max-width:680px;line-height:1.6}
        .audit-stat-card{min-width:0;min-height:118px;align-content:start}
        .audit-stat-card>strong{font-size:clamp(22px,2.2vw,30px);font-variant-numeric:tabular-nums}
        .audit-filter-card,.audit-log-card{min-width:0}
        .audit-filter-grid label{min-width:0}
        .audit-filter-grid input,.audit-filter-grid select{width:100%;min-width:0;max-width:100%;min-height:42px}
        .audit-filter-actions{flex-wrap:wrap;margin-top:4px}
        .audit-filter-actions button,.audit-filter-actions a{min-height:40px}
        .audit-log-card .table-wrap{max-width:100%;overflow-x:auto;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}
        .audit-table{width:100%;border-collapse:separate;border-spacing:0}
        .audit-table th{white-space:nowrap}
        .audit-table td{overflow-wrap:anywhere}
        .audit-action-name{overflow-wrap:anywhere;line-height:1.45}
        .audit-detail summary:focus-visible,.audit-heading-actions a:focus-visible,.audit-filter-actions a:focus-visible,.audit-filter-actions button:focus-visible{outline:3px solid #789b5d;outline-offset:3px}
        .audit-pagination{flex-wrap:wrap;padding:14px 16px}
        .audit-pagination nav{max-width:100%;overflow-x:auto}
        @media(max-width:1050px){
            .audit-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .audit-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:700px){
            .audit-heading{align-items:stretch;gap:12px}
            .audit-heading-actions{display:grid;grid-template-columns:1fr 1fr}
            .audit-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
            .audit-stat-card{padding:13px;min-height:108px}
            .audit-stat-card>span{font-size:8px;line-height:1.4}
            .audit-stat-card>strong{font-size:24px}
            .audit-filter-card{padding:14px}
            .audit-filter-grid{grid-template-columns:1fr;gap:11px}
            .audit-filter-heading,.audit-log-toolbar{align-items:flex-start}
            .audit-result-count{white-space:normal}
            .audit-log-toolbar{padding:14px}
            .audit-log-card .table-wrap{overflow:visible}
            .audit-table,.audit-table tbody{display:block;width:100%;min-width:0}
            .audit-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            .audit-table tbody tr{display:block;margin:12px;border:1px solid var(--line);border-radius:12px;background:#fff;overflow:hidden;box-shadow:0 2px 8px rgba(35,55,30,.04)}
            .audit-table tbody tr td{display:grid;grid-template-columns:minmax(92px,30%) minmax(0,1fr);gap:10px;align-items:start;padding:11px 12px;border-bottom:1px solid #edf0ea;text-align:left;min-width:0}
            .audit-table tbody tr td:last-child{border-bottom:0}
            .audit-table tbody tr td::before{content:attr(data-label);font-size:9px;line-height:1.4;font-weight:850;letter-spacing:.02em;color:var(--muted);text-transform:uppercase}
            .audit-table tbody tr td small{display:block;margin-top:3px;max-width:none;overflow-wrap:anywhere}
            .audit-table tbody tr td.empty-state{display:block;text-align:center;padding:24px 14px}
            .audit-table tbody tr td.empty-state::before{content:none}
            .audit-detail-content{max-width:100%;min-width:0}
            .audit-detail-content pre{max-width:100%;font-size:9px}
            .audit-pagination{padding:12px 14px;align-items:flex-start}
            .audit-integrity-note{margin:12px 0;padding:13px}
        }
        @media(max-width:380px){
            .audit-stat-grid{grid-template-columns:1fr 1fr;gap:7px}
            .audit-stat-card{padding:10px;min-height:100px}
            .audit-stat-card>strong{font-size:21px}
            .audit-heading-actions{grid-template-columns:1fr}
            .audit-table tbody tr td{grid-template-columns:1fr;gap:5px;padding:10px}
        }
        @media print{
            .audit-table,.audit-table tbody{display:table;width:100%}
            .audit-table thead{position:static;width:auto;height:auto;margin:0;overflow:visible;clip:auto;white-space:normal}
            .audit-table tbody tr{display:table-row;margin:0;border:0;box-shadow:none}
            .audit-table tbody tr td{display:table-cell;padding:5px 4px;border:0}
            .audit-table tbody tr td::before{content:none}
        }

        /* Shared FSS application header and grouped navigation */
        html{scroll-padding-top:125px}
        .skip-to-content{position:fixed;top:8px;left:8px;z-index:1000;padding:10px 14px;border-radius:8px;background:#263d20;color:#fff;font-size:12px;font-weight:800;transform:translateY(-160%);transition:transform .15s ease}
        .skip-to-content:focus{transform:translateY(0);color:#fff}
        .site-header{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.97);backdrop-filter:blur(14px);border-bottom:1px solid #dfe7da;box-shadow:0 3px 14px rgba(35,52,29,.045)}
        .site-header-top{background:#fff}
        .site-header-inner{width:min(1540px,100%);min-height:68px;margin:0 auto;padding:10px 30px;display:flex;align-items:center;justify-content:space-between;gap:20px}
        .brand{display:inline-flex;align-items:center;gap:11px;min-width:0;color:#344c29;text-decoration:none}
        .brand:hover{color:#344c29;text-decoration:none}
        .brand-mark{display:grid;place-items:center;flex:0 0 40px;width:40px;height:40px;border:1px solid #dce8d4;border-radius:12px;background:linear-gradient(145deg,#f3f7ef,#e7f0df);font-size:21px}
        .brand-copy{display:grid;gap:4px;min-width:0}
        .brand-copy strong{font-size:12px;line-height:1.2;font-weight:900;letter-spacing:.055em;color:#2f4428}
        .brand-copy small{display:flex;align-items:center;gap:7px;font-size:8px;line-height:1;letter-spacing:.14em;font-weight:800;color:#7a8873}
        .brand-copy small i{display:inline-block;width:4px;height:4px;border-radius:50%;background:#83a36e}
        .header-account{display:flex;align-items:center;gap:10px;min-width:0}
        .header-account-copy{display:grid;gap:3px;min-width:0;text-align:right}
        .header-account-copy strong{max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#344333;font-size:11px;font-weight:800}
        .header-account-copy span{color:#7a8875;font-size:9px}
        .header-avatar{display:grid;place-items:center;flex:0 0 34px;width:34px;height:34px;border:1px solid #dbe6d4;border-radius:50%;background:#edf3e8;color:#49663b;font-size:11px;font-weight:900}
        .header-account form{margin:0}
        .header-signout{display:inline-flex;align-items:center;gap:7px;min-height:34px;padding:7px 11px;border:1px solid #dce5d7;border-radius:8px;background:#fff;color:#52664a;font-size:10px;font-weight:800}
        .header-signout:hover{border-color:#c5d5bb;background:#f5f8f2;color:#38532c}
        .site-navigation-wrap{border-top:1px solid #f0f3ed;background:#fbfcfa}
        .main-nav{display:flex;align-items:center;gap:6px;width:min(1540px,100%);min-height:48px;margin:0 auto;padding:5px 30px;flex-wrap:nowrap}
        .nav-group{position:relative;flex:0 0 auto}
        .nav-menu{position:relative}
        .nav-menu>summary{display:inline-flex;align-items:center;gap:8px;min-height:36px;padding:8px 12px;border:1px solid transparent;border-radius:8px;color:#586653;font-size:10px;font-weight:800;white-space:nowrap;cursor:pointer;list-style:none;user-select:none}
        .nav-menu>summary::-webkit-details-marker{display:none}
        .nav-menu>summary:hover,.nav-menu[open]>summary{border-color:#e2eadd;background:#f2f6ee;color:#3e5b31}
        .nav-menu>summary[aria-current=page],.nav-menu[data-active=true]>summary{border-color:#dce8d4;background:#eaf1e4;color:#38552d}
        .nav-group-icon{display:grid;place-items:center;width:18px;height:18px;border-radius:5px;background:#eef3ea;color:#557447;font-size:12px;line-height:1}
        .nav-chevron{margin-left:2px;color:#84917d;font-size:13px;line-height:1;transition:transform .15s ease}
        .nav-menu[open] .nav-chevron{transform:rotate(180deg)}
        .nav-menu-panel{position:absolute;top:calc(100% + 8px);left:0;z-index:80;display:grid;gap:3px;width:270px;max-width:min(320px,calc(100vw - 28px));padding:9px;border:1px solid #e1e8dc;border-radius:12px;background:#fff;box-shadow:0 14px 34px rgba(35,52,29,.14);animation:nav-panel-in .12s ease-out}
        .nav-menu-panel-wide{width:290px}
        @keyframes nav-panel-in{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
        .nav-menu-label{padding:7px 9px 5px;color:#879381;font-size:8px;font-weight:900;letter-spacing:.12em}
        .nav-menu-label-spaced{margin-top:5px;padding-top:10px;border-top:1px solid #edf1e9}
        .nav-menu-panel>a{display:grid;gap:3px;padding:9px;border-radius:8px;color:#3e4e3a;text-decoration:none}
        .nav-menu-panel>a:hover{background:#f5f8f2;text-decoration:none}
        .nav-menu-panel>a[aria-current=page]{background:#edf4e8;color:#36552b}
        .nav-menu-panel>a>span{font-size:11px;font-weight:800}
        .nav-menu-panel>a>small{font-size:9px;line-height:1.35;color:#82907c}
        .nav-context{margin-left:auto;padding:6px 10px;border:1px solid #e7ece3;border-radius:99px;background:#fff;color:#788573;font-size:8px;font-weight:800;letter-spacing:.04em;white-space:nowrap}
        .page-shell{width:min(1540px,100%);padding:25px 30px 54px}
        #main-content{scroll-margin-top:125px}
        .site-header a:focus-visible,.site-header summary:focus-visible,.site-header button:focus-visible{outline:3px solid #c7d9b9;outline-offset:3px}
        @media(max-width:900px){
            .site-header-inner{padding-inline:20px}
            .main-nav{padding-inline:20px}
            .nav-context{display:none}
        }
        @media(max-width:700px){
            html{scroll-padding-top:115px}
            .site-header-inner{min-height:62px;padding:9px 14px;gap:10px}
            .brand{gap:8px}
            .brand-mark{flex-basis:35px;width:35px;height:35px;border-radius:10px;font-size:18px}
            .brand-copy strong{font-size:10px;letter-spacing:.035em}
            .brand-copy small{font-size:7px;letter-spacing:.1em}
            .header-account{gap:7px}
            .header-account-copy{display:none}
            .header-avatar{flex-basis:31px;width:31px;height:31px;font-size:10px}
            .header-signout{min-height:32px;padding:6px 8px;font-size:9px}
            .site-navigation-wrap{background:#fff}
            .main-nav{min-height:47px;gap:5px;padding:5px 12px;overflow-x:auto;overflow-y:visible;scrollbar-width:none;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
            .main-nav::-webkit-scrollbar{display:none}
            .nav-menu>summary{min-height:34px;padding:7px 10px;font-size:9px}
            .nav-menu-panel{position:fixed;top:108px;left:12px;right:12px;width:auto;max-width:none;max-height:min(65vh,480px);overflow-y:auto}
            .page-shell{padding:18px 14px 38px}
            #main-content{scroll-margin-top:115px}
        }
        @media(max-width:380px){
            .site-header-inner{padding-inline:10px}
            .brand-copy strong{font-size:9px}
            .header-signout{gap:4px;padding-inline:7px}
            .main-nav{padding-inline:9px}
            .nav-menu>summary{gap:6px;padding-inline:8px}
            .page-shell{padding-inline:11px}
        }
        @media(prefers-reduced-motion:reduce){
            .skip-to-content,.nav-chevron{transition:none}
            .nav-menu-panel{animation:none}
        }
        /* FSS navigation refinement: visible grouped tabs, no hidden menus */
        .site-header{background:#fff;border-bottom:1px solid #dfe7da;box-shadow:0 4px 16px rgba(36,52,30,.055)}
        .site-header-top{background:linear-gradient(180deg,#fff 0%,#fcfdfb 100%)}
        .site-header-inner{width:min(1600px,100%);min-height:76px;padding:13px 32px}
        .brand-mark{flex-basis:44px;width:44px;height:44px;border:1px solid #dce8d4;border-radius:13px;box-shadow:inset 0 1px 0 #fff}
        .brand-copy strong{font-size:13px;letter-spacing:.045em}
        .brand-copy small{font-size:8px;letter-spacing:.16em}
        .header-account{gap:11px}
        .header-account-copy strong{font-size:11px}
        .header-avatar{flex-basis:37px;width:37px;height:37px;border:1px solid #d5e2ce;background:linear-gradient(145deg,#f2f7ee,#e7f0df);font-size:12px}
        .header-signout{min-height:36px;padding:8px 12px;border-color:#dce5d7;background:#fff;color:#53684a;font-size:10px}
        .header-signout>span{font-size:13px;transform:rotate(45deg)}
        .site-navigation-wrap{border-top:1px solid #edf1e9;background:#f9fbf7}
        .main-nav{width:min(1600px,100%);min-height:72px;padding:10px 32px 11px;display:flex;align-items:stretch;gap:0;overflow-x:auto;overflow-y:hidden;flex-wrap:nowrap;scrollbar-width:thin;scrollbar-color:#d7e1d0 transparent;-webkit-overflow-scrolling:touch}
        .nav-section{position:relative;display:flex;flex:0 0 auto;flex-direction:column;justify-content:center;gap:6px;min-width:0;padding:0 17px}
        .nav-section:first-child{padding-left:0}
        .nav-section+.nav-section{border-left:1px solid #e2e9dd}
        .nav-section-label{display:flex;align-items:center;gap:6px;color:#82907b;font-size:8px;font-weight:900;letter-spacing:.13em;line-height:1}
        .nav-section-label>span{font-size:11px;color:#718b62}
        .nav-section-links{display:flex;align-items:center;gap:4px;white-space:nowrap}
        .nav-section-links>a{position:relative;display:inline-flex;align-items:center;min-height:32px;padding:7px 9px;border:1px solid transparent;border-radius:7px;color:#596653;font-size:10px;font-weight:750;line-height:1.2;white-space:nowrap;text-decoration:none;transition:background .14s ease,border-color .14s ease,color .14s ease}
        .nav-section-links>a:hover{border-color:#e1e9dc;background:#fff;color:#38552d;text-decoration:none}
        .nav-section-links>a[aria-current=page]{border-color:#d9e6d1;background:#eaf2e5;color:#36572b;font-weight:850;box-shadow:inset 0 -2px 0 #789a63}
        .nav-section-links>a:focus-visible{outline:3px solid #b8cda9;outline-offset:2px}
        .page-shell{width:min(1600px,100%);padding:25px 32px 56px}
        .layout-breadcrumb{display:flex;align-items:center;gap:7px;min-width:0;margin:0 0 15px;color:#8a9585;font-size:9px;font-weight:700;letter-spacing:.015em}
        .layout-breadcrumb a{color:#718567;text-decoration:none}
        .layout-breadcrumb a:hover{color:#395120;text-decoration:underline}
        .layout-breadcrumb .breadcrumb-separator{color:#b5beb0;font-size:12px}
        .layout-breadcrumb [aria-current=page]{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#4c5d46;font-weight:850}
        @media(max-width:1100px){
            .site-header-inner{align-items:center;flex-direction:row}
            .main-nav{width:100%;padding-inline:22px}
            .nav-section{padding-inline:12px}
            .nav-section-links>a{padding-inline:8px;font-size:9px}
            .page-shell{padding-inline:22px}
        }
        @media(max-width:700px){
            .site-header-inner{min-height:62px;padding:9px 14px}
            .brand-mark{flex-basis:36px;width:36px;height:36px;font-size:18px}
            .brand-copy strong{font-size:10px}
            .brand-copy small{font-size:7px}
            .header-account{gap:7px}
            .header-account-copy{display:none}
            .header-avatar{flex-basis:30px;width:30px;height:30px;font-size:10px}
            .header-signout{min-height:31px;padding:6px 8px;font-size:9px}
            .main-nav{min-height:55px;padding:8px 12px;gap:0;scrollbar-width:none}
            .main-nav::-webkit-scrollbar{display:none}
            .nav-section{gap:0;padding:0 9px}
            .nav-section:first-child{padding-left:0}
            .nav-section-label{display:none}
            .nav-section+.nav-section{border-left:1px solid #e5ebe1}
            .nav-section-links{gap:4px}
            .nav-section-links>a{min-height:34px;padding:8px 10px;font-size:9px}
            .page-shell{padding:17px 14px 40px}
            .layout-breadcrumb{margin-bottom:12px;font-size:8px}
        }
        @media(max-width:380px){
            .site-header-inner{padding-inline:10px}
            .brand-copy strong{font-size:9px}
            .header-signout{padding-inline:7px}
            .main-nav{padding-inline:10px}
            .nav-section{padding-inline:7px}
            .nav-section-links>a{padding-inline:8px;font-size:8px}
            .page-shell{padding-inline:11px}
        }
        @media(prefers-reduced-motion:reduce){.nav-section-links>a{transition:none}}
    </style>
</head>
<body>
    @if (auth()->check() && !request()->routeIs('login', 'setup.first-admin'))
        @php
            $currentUser = auth()->user();
            $isSuperAdmin = $currentUser->isSuperAdmin();
            $operationsActive = request()->routeIs('admin.dashboard', 'admin.fields.summary', 'admin.fields.index', 'admin.fields.create', 'admin.fields.edit', 'admin.fields.show', 'admin.schedules.*');
            $reportsActive = request()->routeIs('admin.fields.research-report', 'admin.fields.activity-history*');
            $administrationActive = request()->routeIs('admin.divisions.*', 'admin.users.*', 'admin.audit.*', 'admin.database.*');
            $roleLabel = str($currentUser->role)->replace('_', ' ')->title();
            $userInitials = collect(explode(' ', trim($currentUser->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        @endphp
        <a class="skip-to-content" href="#main-content">Skip to main content</a>
        <header class="site-header">
            <div class="site-header-top">
                <div class="site-header-inner">
                    <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="Field Setup Scheduler home">
                        <span class="brand-mark" aria-hidden="true">🌾</span>
                        <span class="brand-copy"><strong>FIELD SETUP SCHEDULER</strong><small>FSS <i></i> FIELD OPERATIONS</small></span>
                    </a>
                    <div class="header-account">
                        <div class="header-account-copy">
                            <strong>{{ $currentUser->name }}</strong>
                            <span>{{ $roleLabel }}</span>
                        </div>
                        <span class="header-avatar" aria-hidden="true">{{ $userInitials ?: 'U' }}</span>
                        <form method="post" action="{{ route('logout') }}">@csrf<button class="header-signout" type="submit"><span aria-hidden="true">↗</span> Sign out</button></form>
                    </div>
                </div>
            </div>
            <div class="site-navigation-wrap">
                <nav class="main-nav" aria-label="Main navigation">
                    <section class="nav-section" aria-label="Operations">
                        <span class="nav-section-label"><span aria-hidden="true">▦</span> OPERATIONS</span>
                        <div class="nav-section-links">
                            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Overview</a>
                            <a href="{{ route('admin.fields.summary') }}" @if(request()->routeIs('admin.fields.summary')) aria-current="page" @endif>Field Activity Summary</a>
                            <a href="{{ route('admin.fields.index') }}" @if(request()->routeIs('admin.fields.index','admin.fields.create','admin.fields.edit','admin.fields.show')) aria-current="page" @endif>Field Setups</a>
                            @if($currentUser->canViewSchedules())
                                <a href="{{ route('admin.schedules.index') }}" @if(request()->routeIs('admin.schedules.*')) aria-current="page" @endif>Schedule Templates</a>
                            @endif
                        </div>
                    </section>
                    @unless($currentUser->isFieldWorker())
                        <section class="nav-section" aria-label="Reports">
                            <span class="nav-section-label"><span aria-hidden="true">▤</span> REPORTS</span>
                            <div class="nav-section-links">
                                <a href="{{ route('admin.fields.research-report') }}" @if(request()->routeIs('admin.fields.research-report')) aria-current="page" @endif>Research Report</a>
                                <a href="{{ route('admin.fields.activity-history') }}" @if(request()->routeIs('admin.fields.activity-history*')) aria-current="page" @endif>Activity History</a>
                            </div>
                        </section>
                    @endunless
                    @if($isSuperAdmin)
                        <section class="nav-section" aria-label="Administration">
                            <span class="nav-section-label"><span aria-hidden="true">⚙</span> ADMINISTRATION</span>
                            <div class="nav-section-links">
                                <a href="{{ route('admin.divisions.index') }}" @if(request()->routeIs('admin.divisions.*')) aria-current="page" @endif>Divisions</a>
                                <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.index','admin.users.create','admin.users.edit')) aria-current="page" @endif>User Management</a>
                                <a href="{{ route('admin.users.accountability') }}" @if(request()->routeIs('admin.users.accountability')) aria-current="page" @endif>Staff Accountability</a>
                                <a href="{{ route('admin.users.performance') }}" @if(request()->routeIs('admin.users.performance*')) aria-current="page" @endif>Staff Performance</a>
                                <a href="{{ route('admin.audit.index') }}" @if(request()->routeIs('admin.audit.*')) aria-current="page" @endif>Audit Logs</a>
                                <a href="{{ route('admin.database.index') }}" @if(request()->routeIs('admin.database.*')) aria-current="page" @endif>Database &amp; Backups</a>
                            </div>
                        </section>
                    @endif
                </nav>
            </div>
        </header>
    @endif
    <main id="main-content" class="page-shell">
        @if (auth()->check() && !request()->routeIs('login', 'setup.first-admin'))
            @php
                $breadcrumbSection = 'Operations';
                $breadcrumbLabel = 'Overview';
                if (request()->routeIs('admin.fields.summary')) { $breadcrumbLabel = 'Field Activity Summary'; }
                elseif (request()->routeIs('admin.fields.index', 'admin.fields.create', 'admin.fields.edit', 'admin.fields.show')) { $breadcrumbLabel = 'Field Setups'; }
                elseif (request()->routeIs('admin.schedules.*')) { $breadcrumbLabel = 'Schedule Templates'; }
                elseif (request()->routeIs('admin.fields.research-report')) { $breadcrumbSection = 'Reports'; $breadcrumbLabel = 'Research Report'; }
                elseif (request()->routeIs('admin.fields.activity-history*')) { $breadcrumbSection = 'Reports'; $breadcrumbLabel = 'Activity History'; }
                elseif (request()->routeIs('admin.divisions.*')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'Divisions'; }
                elseif (request()->routeIs('admin.users.accountability')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'Staff Accountability'; }
                elseif (request()->routeIs('admin.users.performance*')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'Staff Performance'; }
                elseif (request()->routeIs('admin.users.*')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'User Management'; }
                elseif (request()->routeIs('admin.audit.*')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'Audit Logs'; }
                elseif (request()->routeIs('admin.database.*')) { $breadcrumbSection = 'Administration'; $breadcrumbLabel = 'Database & Backups'; }
            @endphp
            <nav class="layout-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}">FSS</a>
                <span class="breadcrumb-separator" aria-hidden="true">/</span>
                <span>{{ $breadcrumbSection }}</span>
                <span class="breadcrumb-separator" aria-hidden="true">/</span>
                <span aria-current="page">{{ $breadcrumbLabel }}</span>
            </nav>
        @endif
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-error"><strong>Please check the form.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</body>
</html>
