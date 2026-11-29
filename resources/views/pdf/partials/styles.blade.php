<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    td, th {
        box-sizing: border-box;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 10px;
        color: #111827;
        line-height: 1.4;
        padding: 8px;
        margin: 0;
        background-color: #ffffff;
        box-sizing: border-box;
        overflow-x: hidden;
    }

    .document-wrapper {
        width: 100%;
        max-width: 100%;
        padding-left: 0;
        padding-right: 0;
        box-sizing: border-box;
    }

    .document-header {
        display: table;
        width: 100%;
        margin-bottom: 14px;
        margin-top: 0;
        padding: 10px 12px;
        background-color: #f8fafc;
        border: 2px solid #3b82f6;
        border-left-width: 4px;
    }

    .document-header-left {
        display: table-cell;
        width: 60%;
        vertical-align: top;
        padding-right: 12px;
        word-wrap: break-word;
        border-right: 2px solid #e2e8f0;
    }

    .logo-box {
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid #cbd5e1;
    }

    .company-logo {
        max-height: 55px;
        max-width: 130px;
    }

    .company-name {
        font-size: 13px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #0f172a;
        margin-bottom: 4px;
        margin-top: 6px;
        word-wrap: break-word;
        line-height: 1.4;
        border-bottom: 2px solid #3b82f6;
        padding-bottom: 3px;
        display: inline-block;
    }

    .company-activity {
        font-size: 8.5px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 4px;
        margin-top: 6px;
        word-wrap: break-word;
        line-height: 1.4;
        padding-left: 2px;
    }

    .company-description {
        font-size: 7.5px;
        color: #64748b;
        margin-bottom: 6px;
        margin-top: 4px;
        word-wrap: break-word;
        line-height: 1.5;
        font-style: italic;
        padding-left: 2px;
    }

    .company-meta {
        font-size: 7px;
        color: #475569;
        line-height: 1.5;
        margin-bottom: 3px;
        word-wrap: break-word;
        padding-left: 2px;
    }

    .company-meta span {
        display: block;
        word-wrap: break-word;
        padding: 1px 0;
    }

    .document-header-right {
        display: table-cell;
        width: 40%;
        text-align: right;
        vertical-align: middle;
        padding-left: 12px;
        word-wrap: break-word;
    }

    .document-title {
        font-size: 16px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #ffffff;
        margin-bottom: 8px;
        word-wrap: break-word;
        line-height: 1.3;
        padding: 8px 12px;
        background-color: #3b82f6;
        border: 2px solid #2563eb;
        display: inline-block;
    }

    .document-code {
        display: inline-block;
        padding: 6px 12px;
        border: 2px solid #3b82f6;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #1e40af;
        background-color: #eff6ff;
        word-wrap: break-word;
        max-width: 100%;
        margin-top: 6px;
    }

    .document-subtitle {
        font-size: 9px;
        color: #6b7280;
        margin-top: 6px;
    }

    .divider {
        height: 3px;
        background-color: #3b82f6;
        margin: 12px 0;
        border-top: 1px solid #2563eb;
        border-bottom: 1px solid #2563eb;
    }

    .software-info {
        font-size: 7px;
        color: #64748b;
        text-align: right;
        margin-bottom: 8px;
        word-wrap: break-word;
        font-style: italic;
        padding: 4px 8px;
        background-color: #f8fafc;
        display: inline-block;
        border-left: 3px solid #8b5cf6;
        padding-left: 10px;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
    }

    .info-columns {
        display: table;
        width: 100%;
        max-width: 100%;
        border: 1px solid #d1d5db;
        border-collapse: collapse;
        margin-top: 16px;
        box-sizing: border-box;
        table-layout: fixed;
    }

    .info-column {
        display: table-cell;
        width: 50%;
        padding: 12px;
        vertical-align: top;
        border-right: 1px solid #d1d5db;
    }

    .info-column:last-child {
        border-right: none;
    }

    .info-column-title {
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #111827;
        margin-bottom: 8px;
    }

    .info-list {
        margin: 0;
        padding: 0;
    }

    .info-row {
        display: table;
        width: 100%;
        font-size: 9px;
        margin-bottom: 6px;
    }

    .info-row:last-child {
        margin-bottom: 0;
    }

    .info-row-key {
        display: table-cell;
        width: 42%;
        color: #4b5563;
        font-weight: 600;
    }

    .info-row-value {
        display: table-cell;
        width: 58%;
        color: #111827;
    }

    .section-title {
        margin-top: 20px;
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #111827;
    }

    .table {
        width: 100%;
        max-width: 100%;
        border: 1px solid #d1d5db;
        border-collapse: collapse;
        margin-top: 16px;
        box-sizing: border-box;
    }

    .table thead th {
        background-color: #f3f4f6;
        border: 1px solid #d1d5db;
        font-size: 8.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 6px;
        text-align: left;
        color: #111827;
    }

    .table tbody td {
        border: 1px solid #e5e7eb;
        font-size: 8.5px;
        padding: 6px;
        vertical-align: top;
    }

    .table thead th,
    .table tbody td {
        text-align: center;
        vertical-align: middle;
    }

    .table tbody tr:nth-child(even) {
        background-color: #f9fafb;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .text-left {
        text-align: left;
    }

    .summary-table {
        width: 40%;
        margin-left: auto;
        border: 1px solid #d1d5db;
        border-collapse: collapse;
        margin-top: 16px;
    }

    .summary-table td {
        padding: 6px;
        font-size: 9px;
        border-bottom: 1px solid #e5e7eb;
    }

    .summary-table tr:last-child td {
        border-bottom: none;
    }

    .summary-label {
        font-weight: 600;
        color: #4b5563;
    }

    .summary-value {
        text-align: right;
        font-weight: 600;
        color: #111827;
    }

    .summary-total-row td {
        background-color: #111827;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
    }

    .summary-total-row .summary-label,
    .summary-total-row .summary-value {
        color: #ffffff;
    }

    .notes-box {
        margin-top: 18px;
        padding: 12px;
        border: 1px solid #d1d5db;
        background-color: #f9fafb;
        font-size: 9px;
        line-height: 1.5;
        color: #111827;
    }

    .signature-blocks {
        display: table;
        width: 100%;
        margin-top: 30px;
        text-align: center;
    }

    .signature-block {
        display: table-cell;
        width: 33%;
        padding: 0 10px;
    }

    .signature-line {
        margin-top: 45px;
        border-top: 1px solid #d1d5db;
        padding-top: 6px;
        font-size: 8px;
        color: #6b7280;
    }

    .document-footer {
        border-top: 1px solid #d1d5db;
        margin-top: 30px;
        padding-top: 10px;
        padding-bottom: 5px;
        font-size: 7px;
        color: #6b7280;
        text-align: center;
    }

    .document-footer a {
        color: #4b5563;
        text-decoration: none;
    }

    .document-footer strong {
        color: #111827;
    }

    .w-100 {
        width: 100%;
    }

    .mt-12 {
        margin-top: 12px;
    }

    .mt-16 {
        margin-top: 16px;
    }

    .mt-20 {
        margin-top: 20px;
    }

    @page {
        margin: 10mm 8mm;
    }
    
    @media print {
        body {
            margin: 0;
            padding: 0;
        }
        
        .document-wrapper {
            margin: 0;
            padding: 0;
        }
    }
</style>

