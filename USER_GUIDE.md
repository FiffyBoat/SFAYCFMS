# St. Francis of Assisi Youth Choir (SFYC) — Financial Management System User Guide

## 1. System Overview & Access Points

The SFYC Financial Management System has two portals:

1. **Executive Console (`/admin`)** — For choir executives, welfare committee members, and auditors (`President`, `Treasurer`, `Financial Secretary`, `Auditor`, `Welfare Officer`, `Welfare Committee`).
2. **Member Self-Service Portal (`/portal`, `/member/login`)** — For choir members to check their personal dues/levies, view and share verified payment receipts, see disbursed choir welfare support received, and read published choir financial summaries.
3. **Landing Page (`/`)** — Quick entry to both portals.

---

## 2. Roles & Demo Login Accounts

All seeded demo accounts (except your existing `president@sfyc.local` account, whose password was left unchanged) use the password **`SfycDemo@2026!`**:

| Role | Email | Linked Member | Portal Access | Key Responsibilities |
| --- | --- | --- | --- | --- |
| **President** | `president@sfyc.local` | — | `/admin` | Full oversight, user accounts, expense/budget/summary approvals, period closing |
| **Treasurer** | `treasurer@sfyc.local` | `SFYC-10023` (Benjamin Sarpong) | `/admin` & `/portal` | Verify payments/income, disburse approved expenses & welfare, close periods |
| **Financial Secretary** | `secretary@sfyc.local` | `SFYC-10001` (Jackline Osei) | `/admin` & `/portal` | Manage choir members, generate monthly dues, record payments & expenses, build reports |
| **Auditor** | `auditor@sfyc.local` | `SFYC-10027` (Cyril Kofi Daddieh) | `/admin` & `/portal` | Read-only audit across all financial modules + **Audit Log** (`/admin/audit-log`) |
| **Welfare Officer** | `welfare@sfyc.local` | `SFYC-10002` (Cornelia Mensah) | `/admin` & `/portal` | Initiate, review, approve/reject, configure benefit rates, and disburse member welfare cases |
| **Welfare Committee** | `committee@sfyc.local` | `SFYC-10025` (Angela Adjei) | `/admin` & `/portal` | Log member welfare cases (childbirth, wedding, funeral, sickness), review, and approve payouts |
| **Member** | `member@sfyc.local` | `SFYC-10003` (Justina Wilson Sey) | `/portal` only | View personal dues, shareable receipts, disbursed welfare support received, and published summaries |
| **Member** | `francis@sfyc.local` | `SFYC-10024` (Francis Mensah) | `/portal` only | Same as above (seeded with partial payment history) |

> **Security Tip:** Before going live with real choir operations, change all demo passwords and deactivate or replace any test accounts under **Administration & Accounting → User Accounts**.

---

## 3. Choir Dues Collection Workflow (Step-by-Step)

### Step 1: Set Up Financial Year & Monthly Dues Rate
1. Go to **Administration & Accounting → Financial Years** (`/admin/financial-years`).
2. Ensure the current choir year exists and is marked **Active** (`is_active`).
3. Go to **Choir & Membership → Monthly Dues Rates** (`/admin/dues-configurations`).
4. Create a rate (for example, `GH₵ 20.00` effective from the start of the year).

### Step 2: Manage Choir Members
1. Go to **Choir & Membership → Choir Members** (`/admin/members`).
2. Use **New member** to add a member (`SFYC-10035`, name, phone, email, date joined, status).
3. Use **View**, **Edit**, or **Delete** on any row to maintain records.
   - *Note:* Members who already have recorded dues, payments, or welfare records cannot be deleted (the system protects financial history). Set their status to **Inactive** or **Alumni** instead.

### Step 3: Generate Monthly Dues & Special Levies
1. Go to **Choir & Membership → Dues & Levies** (`/admin/dues-assessments`).
2. **Monthly Dues:** Click **Generate monthly dues**, select the Financial Year and any date in the target month, and submit. Every `active` member receives one assessment at the configured monthly rate (re-running for the same month safely skips members who already have one).
3. **Special Levies (e.g., Choir Robes, Concert Levy):** Click **Assess special levy**, pick the Financial Year, levy date, amount per member, and purpose (e.g., `2026 Annual Carols & Robes Levy`). All active members are assessed at once.
4. **Exemptions / Adjustments:** Click **Edit** on a member's assessment to enter an **Approved exemption / adjustment** amount and reason (for example, student concession).

### Step 4: Record, Verify, and Allocate Member Payments
1. **Record Payment** (*Financial Secretary or Treasurer*):
   - Go to **Cash & Ledger → Member Payments** (`/admin/payments`) and click **New payment**.
   - Search the member by membership number or name (e.g., `SFYC-10007` or `Kekeli`), enter the payment date, amount (`GH₵`), method (**Cash** or **Mobile Money**), and MoMo/cash-book reference.
   - The payment starts as **Pending** (notice the warning badge count in the sidebar).
2. **Verify Payment** (*Treasurer, Financial Secretary, or President with `payments.verify`*):
   - On a **Pending** payment row, click **Verify** (or **Reject** if invalid).
   - Verifying atomically:
     - Marks the payment **Verified**,
     - Issues an official receipt number (`SFYC-RCPT-00000001`, etc.) with a unique **Verification Code** and scannable **QR Code**,
     - Posts a balanced double-entry journal entry (Debiting Cash/MoMo Clearing `1000`/`1010`, Crediting Dues Income `4000`).
   - Once verified, click **Receipt** on the row to open/print the official receipt, or click **Share** to open a WhatsApp share message with the signed verification link. On the receipt page, members and executives can also click **Copy Share Link**, **Share on WhatsApp**, **Share** (mobile Web Share), or **Print / Save PDF**.
3. **Allocate Payment to Dues & Levies**:
   - Click **Auto-allocate** on a verified payment row to automatically clear the member's oldest unpaid dues and levies in order (FIFO), **or**
   - Click **Allocate dues** to pick a specific monthly dues or special levy and enter the amount.
   - Each allocated assessment automatically updates its status to **Partial** or **Paid**, and updates the member's balance in the Member Portal immediately.

---

## 4. Other Choir Financial Workflows

### A. Other Choir Income (Donations, Thanksgiving, Ticket Sales)
1. Go to **Cash & Ledger → Other Income** (`/admin/incomes`).
2. Click **New income**, choose or create an **Income Category** inline (`+`), optionally link a **Member** (for thanksgiving, harvest pledges, or member-specific contributions), enter amount, method, donor/source, unique reference, and upload any supporting evidence (PDF/JPG/PNG).
3. An authorized verifier clicks **Verify** (or **Reject**) on the row, which posts the balanced journal entry to the ledger. When a verified income record is linked to a choir member, the system automatically issues a shareable official receipt (`SFYC-INC-00000001`, etc.) visible in both `/admin/incomes` (**Receipt** / **Share**) and the member's `/portal` (**Other verified contributions**).
4. Click **Evidence** on any row with attachments to download supporting documents.

### B. Choir Expenses (Dual-Control Approval Workflow)
Expenses follow strict **segregation of duties**—the person who requests an expense cannot approve their own request:
1. **Create Draft:** Under **Cash & Ledger → Expenses** (`/admin/expenses`), click **New expense**, select/create a category, describe the item, attach receipts/invoices, and save as **Draft**.
2. **Submit:** Click **Submit** on the draft row. All other `President` users receive a notification.
3. **Approve / Reject:** Another executive with `expenses.approve` (e.g., `President`) clicks **Approve** or **Reject** (with mandatory rejection notes).
4. **Disburse:** Once **Approved**, the `Treasurer` (or `President`) clicks **Disburse**, selects **Cash** or **Mobile Money** and enters a payment reference. This marks the expense **Disbursed** and posts the balanced journal entry (`5000 General Expenses` / `1000` or `1010`).

### C. Choir Events (Concerts, Carols Night, Retreats)
1. Go to **Cash & Ledger → Choir Events** (`/admin/events`).
2. Create an event (`Planned` or `Active`).
3. Click **Record transaction** on the event row to log **Event Income** (e.g., ticket sales, sponsorships) or **Event Expense** (e.g., sound & lighting). Each transaction immediately posts to the ledger (`4100 Event Income` / `5200 Event Costs`).
4. The table automatically shows total **Income**, **Expenses**, and **Net surplus**. Click **Edit** on an event to inspect its full **Event Transactions** history at the bottom.

### D. Annual & Event Budgets
1. Go to **Welfare & Governance → Budgets** (`/admin/budgets`).
2. Create a budget for a Financial Year and add itemized **Budget Line Items** by expense category.
3. Click **Submit**, then an approver (`President`) clicks **Approve**. Budget allocations appear automatically in **Financial Reports**.

### E. Committee-Led Member Welfare Cases
Member welfare in SFYC is handled by the **Welfare Committee** and **Welfare Officer** as needs arise—members do not submit welfare requests on `/portal`:
1. **Benefit Rates Setup:** Under **Welfare & Governance → Welfare Cases** (`/admin/welfare-requests`), click **Benefit rates** in the header to configure standard choir amounts per occasion (**Childbirth**, **Wedding / Marriage**, **Funeral / Bereavement**, **Sickness / Hospitalization**, **Emergency Support**).
2. **Welfare Fund Stats:** The top of **Welfare Cases** displays live cards for **Available choir cash**, **Welfare disbursed (YTD)**, **Approved awaiting payout**, and **Pending committee review**.
3. **Log a Case:** A **Welfare Committee** member or **Welfare Officer** clicks **New welfare case**, selects the recipient member, occasion (auto-filling the standard benefit rate, which can be adjusted), urgency (**Normal**, **High**, **Urgent**), and confidential committee notes.
4. **Approve & Disburse:** Another committee member/officer (dual-control prevents approving one's own case) clicks **Approve**, optionally adjusting the **Approved Payout Amount**, or **Reject**. Once approved, the **Welfare Officer** or **Treasurer** clicks **Disburse** (`Cash` or `Mobile Money` + reference) to post to `5100 Welfare Support`.
5. **Member Portal Visibility:** Once disbursed (`paid`), the benefit automatically appears under **Welfare support received** on the recipient member's `/portal` dashboard (date, occasion, payout amount, payment method, and reference). Committee `confidential_notes` remain strictly internal.

### F. Quarterly, Annual & Custom Financial Reports, Exports & Published Summaries
1. **Live Reports (`/admin/financial-reports`)**:
   - Choose a **Report Mode**:
     - **Quarterly Report**: Select **Quarter** (`Q1`, `Q2`, `Q3`, `Q4`) and **Year** (e.g., `Q2 2026`).
     - **Annual Report**: Select **Year** and either **Financial Year** (using the configured Choir Financial Year dates when present) or **Calendar Year**.
     - **Custom Range**: Pick quick presets (**This month**, **Last month**, **This quarter**, **This year**) or custom start/end dates.
   - Review verified income (Dues, Event Income, Other Income), disbursements (Expenses, Event Costs, Welfare Support), net cash movement, dues collection rate %, monthly cash flow table, **Welfare Support by Occasion**, budget headroom, and **Member Dues Arrears / Defaulters**.
   - Use **Export CSV**, **Arrears CSV**, **Print / PDF**, or **Save as draft summary** (creates a draft `FinancialSummary` snapshot in one click for President approval and publication).
2. **Published Summaries for Members (`/admin/financial-summaries`)**:
   - Click **Generate period summary** (or approve a draft saved from Financial Reports).
   - Click **Approve** (`reports.approve`), then **Publish** (`reports.publish`).
   - Published summaries become immediately visible to all choir members at `/portal/summaries`.

### G. Accounting Periods, Cash/Bank Reconciliation & Audit Log
- **Cash & Bank Accounts (`/admin/financial-accounts`)**: Track opening balances and record statement reconciliations (`Reconciled balance`, `Last reconciled date`, notes).
- **Accounting Periods (`/admin/accounting-periods`)**: Click **Close period** once all draft journal entries in that date range are finalized. Closed periods block backdated ledger postings.
- **Audit Log (`/admin/audit-log`)**: Searchable immutable log of financial and membership changes (accessible to `President` and `Auditor`).
- **Database Backups**: Run `php -c tools/php.ini artisan backup:database` manually anytime, or via the automated daily schedule (`02:00` daily).

---

## 5. Replacing Demo Data with Real Choir Data

1. **Keep the 34 seeded choir members** (`SFYC-10001`–`SFYC-10034`) and update their emails, phone numbers, or statuses directly in **Choir Members** (and remove any sample records like `SFYC-001` / `SFYC-002` if unused).
2. **To start from a completely clean ledger** (removing all demo dues, payments, expenses, events, and budgets while keeping roles, chart of accounts, and the 34 choir members):
   - Delete demo records in `/admin` (for unposted records), **or** run a fresh migration + production seeders:
     ```bash
     php -c tools/php.ini artisan migrate:fresh --seed
     ```
   - *(Warning: `migrate:fresh` wipes the entire database! If you run it, recreate your `President` user account via the CLI or Executive Console and re-run `RolesAndPermissionsSeeder`, `AccountingSetupSeeder`, and `ChoirMembersSeeder` instead of `DemoDataSeeder`.)*
