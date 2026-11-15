<?php
/* Shared CSS + topbar for all admin pages.
   Usage: include this file, then echo <div class="content"> ... </div>
*/
?>
<link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
   *,
   *::before,
   *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
   }

   body {
      font-family: 'Inter', sans-serif;
      background: #f5f6fa;
      display: flex;
      min-height: 100vh;
      color: #1a1a2e
   }

   .sidebar {
      width: 76px;
      min-height: 100vh;
      background: linear-gradient(180deg, #6A5AE0 0%, #7B61FF 60%, #4F8CFF 100%);
      display: flex;
      flex-direction: column;
      position: fixed;
      left: 0;
      top: 0;
      z-index: 1000;
      transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      overflow: hidden;
      white-space: nowrap;
   }

   .sidebar:hover {
      width: 220px;
      box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
   }

   .sb-brand {
      padding: 1.25rem 1rem 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, .12);
      display: flex;
      align-items: center;
      gap: 12px;
   }

   .sb-vb {
      width: 38px;
      height: 38px;
      background: #fff;
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: .95rem;
      color: #6A5AE0;
      flex-shrink: 0;
      margin-left: 2px;
   }

   .sb-brand-text {
      display: flex;
      flex-direction: column;
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
      transition: opacity 0.2s, visibility 0.2s;
   }

   .sidebar:hover .sb-brand-text {
      opacity: 1;
      visibility: visible;
      pointer-events: auto;
      transition-delay: 0.05s;
   }

   .sb-brand h2 {
      color: #fff;
      font-size: .9rem;
      font-weight: 700
   }

   .sb-brand p {
      color: rgba(255, 255, 255, .5);
      font-size: .65rem;
      text-transform: uppercase;
      letter-spacing: .08em
   }

   .sb-profile {
      padding: .85rem 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, .1);
      display: flex;
      align-items: center;
      gap: 12px;
   }

   .sb-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: #F3F0FF;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: .8rem;
      color: #6A5AE0;
      flex-shrink: 0;
      margin-left: 3px;
   }

   .sb-pinfo {
      display: flex;
      flex-direction: column;
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
      transition: opacity 0.2s, visibility 0.2s;
   }

   .sidebar:hover .sb-pinfo {
      opacity: 1;
      visibility: visible;
      pointer-events: auto;
      transition-delay: 0.05s;
   }

   .sb-pname {
      display: block;
      font-size: .8rem;
      color: #fff;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 130px
   }

   .sb-psec {
      font-size: .68rem;
      color: rgba(255, 255, 255, .5)
   }

   .sb-nav {
      padding: .75rem 0;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: .2rem
   }

   .nav-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: .8rem 1rem;
      color: rgba(255, 255, 255, .72);
      font-size: .85rem;
      font-weight: 500;
      text-decoration: none;
      transition: all .2s;
      border-left: 3px solid transparent
   }

   .nav-item:hover,
   .nav-item.active {
      background: rgba(255, 255, 255, .1);
      color: #fff;
      border-left-color: #fff
   }

   .nav-item i {
      width: 24px;
      font-size: 1rem;
      text-align: center;
      flex-shrink: 0;
      margin-left: 5px;
   }

   .nav-item span {
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
      transition: opacity 0.2s, visibility 0.2s;
   }

   .sidebar:hover .nav-item span {
      opacity: 1;
      visibility: visible;
      pointer-events: auto;
      transition-delay: 0.05s;
   }

   .sb-footer {
      padding: 1rem 0;
      border-top: 1px solid rgba(255, 255, 255, .12)
   }

   .sb-footer a {
      display: flex;
      align-items: center;
      gap: 12px;
      color: rgba(255, 255, 255, .6);
      font-size: .85rem;
      text-decoration: none;
      padding: 0 1rem;
   }

   .sb-footer a i {
      width: 24px;
      text-align: center;
      flex-shrink: 0;
      margin-left: 5px;
   }

   .sb-footer a span {
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
      transition: opacity 0.2s, visibility 0.2s;
   }

   .sidebar:hover .sb-footer a span {
      opacity: 1;
      visibility: visible;
      pointer-events: auto;
      transition-delay: 0.05s;
   }

   .sb-footer a:hover {
      color: #fff
   }

   .main {
      margin-left: 76px;
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
   }

   @media (min-width: 769px) {

      .sidebar:hover~.main,
      body:has(.sidebar:hover) .main {
         margin-left: 220px !important;
      }
   }

   .topbar {
      background: #fff;
      padding: .85rem 1.75rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid #eee;
      position: sticky;
      top: 0;
      z-index: 50;
      box-shadow: 0 1px 4px rgba(0, 0, 0, .04)
   }

   .topbar-right {
      display: flex;
      align-items: center;
      gap: .9rem
   }

   .admin-info {
      text-align: right
   }

   .admin-info strong {
      display: block;
      font-size: .82rem;
      font-weight: 600
   }

   .admin-info span {
      font-size: .72rem;
      color: #9ca3af
   }

   .av {
      width: 36px;
      height: 36px;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-weight: 700;
      font-size: .85rem
   }

   .btn-logout {
      background: #e53e3e;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: .4rem .95rem;
      font-size: .8rem;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: .4rem;
      font-family: 'Inter', sans-serif;
      text-decoration: none
   }

   .btn-logout:hover {
      background: #c53030;
      color: #fff
   }

   .content {
      padding: 1.5rem 1.75rem;
      flex: 1
   }

   .page-head {
      margin-bottom: 1.4rem
   }

   .page-head h1 {
      font-size: 1.15rem;
      font-weight: 700;
      color: #1a1a2e
   }

   .page-head p {
      font-size: .82rem;
      color: #6b7280;
      margin-top: .2rem
   }

   .panel {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
      overflow: hidden;
      margin-bottom: 1.25rem
   }

   .panel-header {
      padding: .9rem 1.25rem;
      border-bottom: 1px solid #f3f4f6;
      display: flex;
      align-items: center;
      justify-content: space-between
   }

   .panel-header h3 {
      font-size: .92rem;
      font-weight: 700;
      color: #1a1a2e;
      display: flex;
      align-items: center;
      gap: .5rem
   }

   .panel-header h3 i {
      color: #6A5AE0
   }

   .panel-body {
      padding: 1.25rem
   }

   .badge-pill {
      padding: .22rem .7rem;
      border-radius: 20px;
      font-size: .7rem;
      font-weight: 700
   }

   .badge-green {
      background: #dcfce7;
      color: #166534
   }

   .flash {
      padding: .65rem 1rem;
      border-radius: 9px;
      font-size: .82rem;
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: .5rem
   }

   .flash.success {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      color: #166534
   }

   .flash.error {
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #b91c1c
   }

   .form-field {
      margin-bottom: .9rem
   }

   .form-field label {
      display: block;
      font-size: .75rem;
      font-weight: 600;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .35rem
   }

   .form-field input,
   .form-field select {
      width: 100%;
      padding: .6rem .9rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 9px;
      font-size: .85rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      background: #fafafa;
      transition: border-color .2s
   }

   .form-field input:focus,
   .form-field select:focus {
      border-color: #6A5AE0;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(106, 90, 224, .12)
   }

   .btn-green {
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      border: none;
      border-radius: 9px;
      padding: .65rem 1.4rem;
      font-size: .88rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: .45rem;
      transition: all .2s;
      box-shadow: 0 2px 8px rgba(106, 90, 224, .25)
   }

   .btn-green:hover {
      background: linear-gradient(135deg, #5b4bd1, #3b7be8);
      box-shadow: 0 4px 14px rgba(106, 90, 224, .35);
      color: #fff
   }

   .btn-green.full {
      width: 100%;
      justify-content: center
   }

   table {
      width: 100%;
      border-collapse: collapse;
      font-size: .82rem
   }

   thead th {
      padding: .6rem 1rem;
      text-align: left;
      font-weight: 600;
      font-size: .73rem;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: .05em;
      border-bottom: 1px solid #f0f0f0;
      background: #fafafa
   }

   tbody tr {
      border-bottom: 1px solid #f9f9f9;
      transition: background .15s
   }

   tbody tr:last-child {
      border: none
   }

   tbody tr:hover {
      background: #f9fafb
   }

   tbody td {
      padding: .7rem 1rem;
      color: #374151;
      vertical-align: middle
   }

   .tbl-wrap {
      overflow-x: auto
   }

   .tbl-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: .75rem 1.25rem;
      border-top: 1px solid #f3f4f6;
      font-size: .78rem;
      color: #9ca3af
   }

   .edit-btn {
      width: 30px;
      height: 30px;
      border: 1.5px solid #e5e7eb;
      border-radius: 7px;
      background: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: #6b7280;
      font-size: .78rem;
      text-decoration: none;
      transition: all .2s
   }

   .edit-btn:hover {
      border-color: #6A5AE0;
      color: #6A5AE0
   }

   .link-green {
      color: #6A5AE0;
      font-size: .8rem;
      font-weight: 600;
      text-decoration: none
   }

   .link-green:hover {
      text-decoration: underline
   }

   .av-init {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: .65rem;
      font-weight: 700;
      color: #fff;
      margin-right: .5rem;
      flex-shrink: 0
   }

   .sec-badge {
      display: inline-block;
      padding: .2rem .65rem;
      border-radius: 20px;
      font-size: .72rem;
      font-weight: 600
   }

   .sec-luna {
      background: #dbeafe;
      color: #1d4ed8
   }

   .sec-rizal {
      background: #fef9c3;
      color: #92400e
   }

   .sec-palma {
      background: #fce7f3;
      color: #9d174d
   }

   .sec-mabini {
      background: #ede9fe;
      color: #5b21b6
   }

   .sec-bonifacio {
      background: #dcfce7;
      color: #166534
   }

   .sec-default {
      background: #f3f4f6;
      color: #374151
   }

   .pagination {
      display: flex;
      align-items: center;
      gap: .35rem
   }

   .pg-btn {
      width: 30px;
      height: 30px;
      border: 1.5px solid #e5e7eb;
      border-radius: 7px;
      background: #fff;
      font-size: .8rem;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      text-decoration: none;
      color: #374151;
      transition: all .2s
   }

   .pg-btn.active {
      background: #6A5AE0;
      border-color: #6A5AE0;
      color: #fff
   }

   .pg-btn:hover:not(.active):not(.disabled) {
      border-color: #6A5AE0;
      color: #6A5AE0
   }

   .pg-btn.disabled {
      opacity: .4;
      pointer-events: none
   }

   .stat-cards {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
      gap: 1rem;
      margin-bottom: 1.25rem
   }

   .stat-card {
      background: #fff;
      border-radius: 12px;
      padding: 1.1rem 1.25rem;
      box-shadow: 0 2px 10px rgba(0, 0, 0, .05)
   }

   .stat-card .label {
      font-size: .7rem;
      color: #9ca3af;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: .06em
   }

   .stat-card .value {
      font-size: 1.9rem;
      font-weight: 700;
      color: #1a1a2e;
      line-height: 1;
      margin: .3rem 0
   }

   .stat-card .sub {
      font-size: .75rem;
      color: #6b7280
   }

   .stat-card i {
      color: #6A5AE0;
      font-size: 1.1rem;
      margin-bottom: .4rem
   }

   .mobile-topbar-header {
      display: none;
   }

   /* ── Modern Mobile Responsive Dropdown Accordion Menu (<= 768px) ── */
   @media (max-width: 768px) {
      body {
         flex-direction: column !important;
      }

      .main {
         margin-left: 0 !important;
         width: 100% !important;
      }

      .mobile-topbar-header {
         display: flex !important;
         align-items: center;
         justify-content: space-between;
         background: #FFFFFF;
         padding: 0.5rem 0.9rem;
         border-bottom: 1px solid #E6E9FF;
         position: sticky;
         top: 0;
         z-index: 9999;
         box-shadow: 0 2px 8px rgba(106, 90, 224, 0.08);
      }

      .mobile-brand-group {
         display: flex;
         align-items: center;
         gap: 0.5rem;
         font-weight: 700;
         font-size: 0.9rem;
         color: #14172B;
      }

      .mobile-brand-group img {
         width: 28px !important;
         height: 28px !important;
      }

      .mobile-menu-btn {
         background: #F3F0FF;
         color: #6A5AE0;
         border: 1.5px solid #E6E9FF;
         width: 34px;
         height: 34px;
         border-radius: 8px;
         display: flex;
         align-items: center;
         justify-content: center;
         font-size: 0.95rem;
         cursor: pointer;
      }

      .sidebar {
         width: 100% !important;
         height: auto !important;
         min-height: 0 !important;
         position: fixed !important;
         top: 45px !important;
         left: 0 !important;
         right: 0 !important;
         z-index: 9998 !important;
         background: linear-gradient(180deg, #6A5AE0 0%, #7B61FF 100%) !important;
         max-height: 0 !important;
         opacity: 0 !important;
         display: flex !important;
         flex-direction: column !important;
         overflow: hidden !important;
         pointer-events: none !important;
         transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s ease !important;
         box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
         white-space: normal !important;
         border-bottom-left-radius: 14px;
         border-bottom-right-radius: 14px;
         padding: 0 !important;
      }

      body.sidebar-open .sidebar {
         max-height: 520px !important;
         opacity: 1 !important;
         pointer-events: auto !important;
         padding: 0.25rem 0 0.5rem !important;
         overflow-y: auto !important;
      }

      .sb-brand,
      .sb-drawer-close,
      .sidebar-overlay {
         display: none !important;
      }

      /* Ensure sidebar hover expansion is disabled on mobile */
      .sidebar:hover {
         width: 100% !important;
         box-shadow: none !important;
      }

      .sb-brand-text,
      .sb-pinfo,
      .nav-item span,
      .sb-footer a span {
         opacity: 1 !important;
         visibility: visible !important;
         pointer-events: auto !important;
      }

      .sb-profile {
         padding: 0.5rem 0.85rem !important;
         gap: 0.5rem !important;
      }

      .sb-avatar {
         width: 32px !important;
         height: 32px !important;
         font-size: 0.8rem !important;
         border-radius: 8px !important;
      }

      .sb-pname {
         font-size: 0.78rem !important;
      }

      .sb-psec {
         font-size: 0.65rem !important;
      }

      .sb-nav {
         padding: 0.35rem 0.5rem !important;
         gap: 0.2rem !important;
      }

      .nav-item {
         padding: 0.45rem 0.65rem !important;
         border-radius: 8px !important;
         font-size: 0.8rem !important;
         gap: 0.6rem !important;
      }

      .nav-item i {
         font-size: 0.95rem !important;
         width: 18px !important;
      }

      .sb-footer {
         padding: 0.35rem 0.5rem !important;
      }

      .sb-footer a {
         padding: 0.45rem 0.65rem !important;
         border-radius: 8px !important;
         font-size: 0.8rem !important;
         gap: 0.6rem !important;
      }

      .sb-footer a i {
         font-size: 0.95rem !important;
         width: 18px !important;
      }

      .topbar {
         flex-direction: column;
         align-items: flex-start;
         gap: 0.75rem;
         padding: 1rem;
      }

      .topbar .btn-logout {
         display: none !important;
      }

      .content {
         padding: 1rem;
      }

      .dash-top,
      .dash-bottom,
      .stat-cards-col,
      .stat-cards {
         grid-template-columns: 1fr !important;
      }

      table,
      .tbl-wrap {
         display: block;
         overflow-x: auto;
         white-space: nowrap;
         width: 100%;
      }
   }
</style>