# 🇳🇵 SIMPLE NEPALI ACCOUNTING SYSTEM

## ✅ Yo Project Ma K K Xa:

### 📁 Files (11 files total):

1. **config.php** - Database connection
2. **login.php** - Login page
3. **dashboard.php** - Main dashboard
4. **header.php** - Navigation menu
5. **style.css** - Design/styling
6. **ledgers.php** - View all ledgers
7. **ledger_add.php** - Add new ledger
8. **ledger_edit.php** - Edit ledger
9. **ledger_delete.php** - Delete ledger
10. **vouchers.php** - View all vouchers
11. **voucher_add.php** - Add new voucher
12. **logout.php** - Logout

---

## 🚀 Setup Instructions (EASY):

### Step 1: Database Check
Timro database ma yo tables hunu parxa (already xa):
- ✅ users
- ✅ account_groups
- ✅ ledgers
- ✅ vouchers
- ✅ voucher_types
- ✅ voucher_details

### Step 2: Files Copy Garnus
1. Sab 12 files download garnus
2. Timro project folder ma paste garnus (htdocs/accounting)
3. That's it!

### Step 3: Login Details
**Username:** (timro database ma jati users xa tei use garnus)
**Password:** (database ma password hash xa, naya user create garnu parxa)

---

## 🔧 User Create Garnus (Important!):

Agar login garna mildaina bhane, database ma user add garnus:

```sql
INSERT INTO users (username, password, full_name, user_type) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'Admin');
```

Login:
- Username: admin
- Password: password

---

## 📝 Features:

### Dashboard:
- ✅ Cash total
- ✅ Bank total
- ✅ Total ledgers count
- ✅ Total vouchers count
- ✅ Recent vouchers table

### Ledgers:
- ✅ View all ledgers
- ✅ Add new ledger
- ✅ Edit ledger
- ✅ Delete ledger
- ✅ Shows: Code, Name, Group, Opening Balance, Current Balance

### Vouchers:
- ✅ View all vouchers
- ✅ Add new voucher
- ✅ Shows: Voucher No, Date, Type, Amount, Narration

---

## 🎯 Kasto Use Garne:

### 1. Login:
```
1. Browser ma: http://localhost/accounting/login.php
2. Username ra password halna
3. Login button click garnus
```

### 2. Dashboard:
```
- Login paxi automatic dashboard ma janxa
- Cash, Bank totals dekhinxa
- Recent vouchers dekhinxa
```

### 3. Ledgers:
```
- Navbar ma "Ledgers" click garnus
- "Add New Ledger" click garera naya ledger add garnus
- Edit/Delete buttons use garnus
```

### 4. Vouchers:
```
- Navbar ma "Vouchers" click garnus
- "Add New Voucher" click garera naya voucher add garnus
```

---

## 🐛 Common Problems & Solutions:

### Problem 1: Login Page Khuldaina
**Solution:** 
- Apache/MySQL running xa ki check garnus (XAMPP)
- http://localhost/accounting/login.php try garnus

### Problem 2: Login Hudaina
**Solution:**
- Database ma user xa ki check garnus
- Mathi diyeko SQL run garera naya user create garnus

### Problem 3: "Table doesn't exist" Error
**Solution:**
- Timro database name "nepali_accounting" xa ki check garnus
- config.php ma database name sahi xa ki check garnus

### Problem 4: Blank Page Aauxa
**Solution:**
- PHP errors on garnus xampp ma
- php.ini ma: display_errors = On
- XAMPP restart garnus

---

## 💡 Important Notes:

### Database Configuration:
```php
// config.php ma yo xa:
$host = 'localhost';
$dbname = 'nepali_accounting';  // CHANGE IF DIFFERENT
$username = 'root';
$password = '';  // CHANGE IF YOU HAVE PASSWORD
```

### Security:
- Login system working xa
- Session management working xa
- Password hash gareko xa

---

## 📊 Yo System Le K Gardaina (Future ma add garna sakinu):

- ❌ Voucher details (debit/credit entries) - basic matra xa
- ❌ Reports (Profit/Loss, Balance Sheet)
- ❌ User management (add/edit/delete users)
- ❌ Ledger register/statement
- ❌ Date filter

---

## ✨ Yo System Ko Features:

### Simple & Clean:
- ✅ Easy to understand code
- ✅ Clean design
- ✅ Responsive (mobile ma pani kaam garxa)
- ✅ No complex code

### Working Features:
- ✅ Login/Logout
- ✅ Dashboard with summary
- ✅ Add/Edit/Delete Ledgers
- ✅ Add Vouchers
- ✅ View all data in tables

---

## 🎓 Code Structure:

```
accounting/
├── config.php          (Database connection)
├── login.php           (Login page)
├── header.php          (Navigation menu)
├── dashboard.php       (Main page)
├── style.css           (Design)
├── ledgers.php         (View ledgers)
├── ledger_add.php      (Add ledger)
├── ledger_edit.php     (Edit ledger)
├── ledger_delete.php   (Delete ledger)
├── vouchers.php        (View vouchers)
├── voucher_add.php     (Add voucher)
└── logout.php          (Logout)
```

---

## 🚀 Next Steps:

### Basic Use:
1. Login garnus
2. Ledgers add garnus
3. Vouchers add garnus
4. Dashboard ma summary hernus

### Advanced (Aafai Sikera):
1. Voucher details add functionality
2. Reports banaunus
3. More filters add garnus

---

## 📞 Help Needed?

Agar kuni problem ayo bhane:
1. Error message screenshot pathaunus
2. Kun page ma error ayo tyo bhannus
3. Database structure check garnus

---

## ✅ Testing Checklist:

- [ ] Login works
- [ ] Dashboard loads
- [ ] Can view ledgers
- [ ] Can add new ledger
- [ ] Can edit ledger
- [ ] Can delete ledger
- [ ] Can view vouchers
- [ ] Can add new voucher
- [ ] Logout works

---

**THIS IS A SIMPLE, WORKING SYSTEM!**
**NO COMPLEX CODE!**
**EASY TO UNDERSTAND!**

Good Luck! 😊🇳🇵
