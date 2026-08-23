<?php
/* Shared CSS + topbar for all admin pages.
   Usage: include this file, then echo <div class="content"> ... </div>
*/
?>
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
      width: 210px;
      min-height: 100vh;
      background: #1a5c2a;
      display: flex;
      flex-direction: column;
      position: fixed;
      left: 0;
      top: 0;
      z-index: 100
   }

   .sidebar-brand {
      padding: 1.25rem 1rem 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, .12)
   }

   .sidebar-brand .vb-badge {
      width: 38px;
      height: 38px;
      background: #fff;
      border-radius: 9px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: .95rem;
      color: #1a5c2a;
      margin-bottom: .4rem
   }

   .sidebar-brand h2 {
      color: #fff;
      font-size: .9rem;
      font-weight: 700
   }

   .sidebar-brand p {
      color: rgba(255, 255, 255, .5);
      font-size: .65rem;
      text-transform: uppercase;
      letter-spacing: .08em
   }

   .sidebar nav {
      padding: .75rem 0;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: .1rem
   }

   .nav-item {
      display: flex;
      align-items: center;
      gap: .65rem;
      padding: .68rem 1.1rem;
      color: rgba(255, 255, 255, .72);
      font-size: .82rem;
      font-weight: 500;
      text-decoration: none;
      transition: all .2s;
      border-left: 3px solid transparent
   }

   .nav-item:hover,
   .nav-item.active {
      background: rgba(255, 255, 255, .1);
      color: #fff;
      border-left-color: #86efac
   }

   .nav-item i {
      width: 16px;
      font-size: .82rem
   }

   .sidebar-footer {
      padding: 1rem;
      border-top: 1px solid rgba(255, 255, 255, .12);
      display: flex;
      flex-direction: column;
      gap: .5rem
   }

   .sidebar-footer a {
      display: flex;
      align-items: center;
      gap: .5rem;
      color: rgba(255, 255, 255, .6);
      font-size: .8rem;
      text-decoration: none
   }

   .sidebar-footer a:hover {
      color: #fff
   }

   .main {
      margin-left: 210px;
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh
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
      background: #1a5c2a;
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
      color: #1a5c2a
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
      border-color: #1a5c2a;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(26, 92, 42, .08)
   }

   .btn-green {
      background: #1a5c2a;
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
      transition: background .2s
   }

   .btn-green:hover {
      background: #14471f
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
      border-color: #1a5c2a;
      color: #1a5c2a
   }

   .link-green {
      color: #1a5c2a;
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
      background: #1a5c2a;
      border-color: #1a5c2a;
      color: #fff
   }

   .pg-btn:hover:not(.active):not(.disabled) {
      border-color: #1a5c2a;
      color: #1a5c2a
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
      color: #1a5c2a;
      font-size: 1.1rem;
      margin-bottom: .4rem
   }

   /* GLOBAL RESPONSIVE RULES */
   @media (max-width: 768px) {

      /* CRITICAL: Force scrolling on mobile */
      html,
      body {
         overflow: auto !important;
         height: auto !important;
      }

      .main {
         height: auto !important;
         overflow: auto !important;
         margin-left: 0 !important;
         margin-bottom: 65px !important;
      }

      .content {
         overflow: auto !important;
         padding: 1rem !important;
      }

      /* Mobile Bottom Navigation */
      .sidebar {
         width: 100%;
         height: 65px;
         min-height: auto;
         top: auto;
         bottom: 0;
         flex-direction: row;
         border-top: 1px solid rgba(255, 255, 255, 0.12);
         z-index: 9999;
         overflow: visible;
      }

      .sidebar-brand,
      .sidebar-footer {
         display: none;
      }

      .sidebar nav {
         padding: 0;
         flex-direction: row;
         justify-content: space-around;
         align-items: center;
         width: 100%;
         overflow-x: auto;
         gap: 0;
      }

      .nav-item {
         flex-direction: column;
         gap: 4px;
         padding: 8px 4px;
         font-size: 0.65rem;
         border-left: none;
         border-top: 3px solid transparent;
         flex: 1;
         text-align: center;
         justify-content: center;
         min-width: 70px;
      }

      .nav-item i {
         width: auto;
         margin-left: 0;
         font-size: 1.2rem;
      }

      .nav-item:hover,
      .nav-item.active {
         border-left: none;
         border-top-color: #86efac;
         background: rgba(255, 255, 255, 0.1);
      }

      /* Topbar */
      .topbar {
         flex-direction: column;
         align-items: flex-start;
         gap: 10px;
         padding: 1rem;
         position: relative;
      }

      .topbar-right {
         width: 100%;
         display: flex;
         flex-wrap: wrap;
         gap: 5px;
         justify-content: flex-start;
      }

      /* Convert Grids to single column on mobile */
      .stat-cards {
         grid-template-columns: 1fr !important;
      }

      /* Tables */
      table,
      .tbl-wrap {
         display: block;
         overflow-x: auto;
         white-space: nowrap;
         width: 100%;
      }

      .panel {
         overflow-x: hidden;
      }

      .panel-body {
         overflow-x: auto;
      }

      /* Panel tweaks */
      .panel-header {
         flex-direction: column;
         gap: 8px;
         align-items: flex-start;
      }

      .page-head h1 {
         font-size: 1rem;
      }
   }
</style>