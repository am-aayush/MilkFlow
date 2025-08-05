# MilkFlow - Dairy Procurement Management System

**Milk Flow** is a PHP & MySQL-powered web application designed for individuals or organizations that collect milk from multiple farmers and sell it in bulk to large dairy companies. The system centralizes milk collection, payment, and operational metrics into an easy-to-use dashboard—streamlining both administrative and financial management.

---

## 🚀 Features

### 1. 📥 CSV-Based Data Import
- Accepts daily or periodic milk collection data in a standardized `.csv` format.
- **Essential fields**: collection station, date, shift, farmer code, animal type, milk component values (FAT, SNF), volume, rate, and calculated amount.

### 2. 🧮 Automated Calculations
- Computes total milk collected, total revenue, payment received, pending payment, payout, pending payout, profit/loss, and net profit/loss.

### 3. 📊 Dynamic Dashboards
- **Overall Dashboard**: Summarized metrics—milk, revenue, balances, and profit/loss.
- **Monthly & Periodic Dashboards**: Filter by custom date ranges.
- **Visual indicators**: Instantly view business health with highlighted cards.

### 4. 🧑‍🌾 Farmer Management
- View/search individual **farmer profiles** showing milk supplied, payments, and pending balances.
- **Farmer-wise summaries** and payment statements.
- Transparent & searchable data.

### 5. 🖥️ Intuitive Navigation and Interface
- Clean, card-based UI that shows **key performance metrics at a glance**.
- Sidebar menu with easy access to dashboards, imports, reports, and farmer data.
- **Responsive layout**: optimized for desktops and tablets.
- ✨ **Visually pleasing and professional** design—optimized for readability and user experience.

### 6. 📄 Reports & Notifications
- Generate detailed/summarized reports by period or farmer.
- Get alerts on pending payouts or unprocessed records.

---

## 🗂️ Data Flow & Structure

### 📄 CSV Format

| Column     | Description                          |
|------------|--------------------------------------|
| STATION    | Station code (collection center)     |
| DATE       | Collection date                      |
| SFT        | Shift/session (e.g., Morning ‘M’)    |
| FarmerCode | Farmer code/identifier               |
| ANIMAL     | Animal type/identifier               |
| FAT        | Fat %                                |
| SNF        | Solid-Not-Fat %                      |
| CLR        | Reserved                             |
| WAT        | Water content                        |
| LTR        | Litres collected                     |
| RATE       | Rate per litre                       |
| AMOUNT     | Total amount (pre-calculated or system-generated) |

---

## 🔄 Typical Workflow

1. **Data Entry**: Upload CSV file.
2. **Processing**: System parses and calculates totals.
3. **Dashboard**: Admin/collector reviews daily or monthly metrics.
4. **Reconciliation**: Payout tracking and payment updates.
5. **Reporting**: Generate statements, filter by time or farmer.

---

## 🧑‍💼 User Roles

- **Manager/Operator**: Handles uploads, reports, dashboards, and farmer payments.

---

## 🧰 Technologies Used

- **Backend**: PHP (data processing, dashboard logic)
- **Database**: MySQL (stores transactions, farmer data)
- **Frontend**: HTML5, CSS3, JavaScript (modern, responsive interface)
- **Importing**: CSV parsing and validation

---
## 📈 Screenshots & Highlights

- **Main Dashboard**: All key stats visible at a glance.
- **Monthly View**: Custom date range filtering.
- **Farmer List**: Sortable/searchable table.
- **Farmer Detail View**: Transaction history & settlement.
- **UI**: ✨ Clean, minimal, professional, and focused on usability. The layout ensures that both new and experienced users can navigate the app with zero confusion.
<div style="display:flex; justify-content:center; align-items:center; gap:10px;  width:100%;">
    <div><img src="screenshots/1.png"/> </div>
    <div>
        <div><img src="screenshots/2.png"/></div>
        <div><img src="screenshots/3.png"/></div>
    </div>
</div>

---

## ⚙️ Getting Started

### 1. Clone the Repo
```bash
git clone <https://github.com/am-aayush/MilkFlow.git>
```

### 2. Setup Database
- Create a database named Milkflow 
- Import `milkflow.sql` file inside it

### 3. Run the App
- Deploy to XAMPP or server with PHP & MySQL.
- Visit `localhost/milkflow/`

### 4. Import CSV
- Use sidebar: **Data > Import**.
- Upload your milk collection file.
- View updated metrics on dashboard.

---



## 📜 License & Contribution

This project is open for **educational and operational use** in dairy collection.

### 💡 Contributions Welcome
- Open issues or submit pull requests.
- Add features, reports, or improve design!

---

## ❤️ Made with Love
Built to simplify dairy procurement for small to medium-scale milk collectors.  
_Transparency, speed, and simplicity — that’s what Milk Flow stands for._

---

## 📬 Acknowledgements

- Inspired by real-world needs of village-based milk collection.

---