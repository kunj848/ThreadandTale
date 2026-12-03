# Thread & Tale - Enterprise Desktop Application Installer (.exe) Guide

Thread & Tale Administrator Portal નું સંપૂર્ણ Windows Desktop Software (`.exe` Installer) તૈયાર કરવામાં આવ્યું છે જેને તમે કોઈપણ Windows PC માં સરળતાથી ઇન્સ્ટોલ કરી શકો છો.

---

## 🌟 ૧. તુરંત ડેસ્કટોપ એપ ચલાવવા માટે (Instant Launch):
તમારા પ્રોજેક્ટ ફોલ્ડરમાં રહેલી આ ફાઇલ પર **Double-Click** કરો:
```
Launch_Desktop_App.bat
```
- આ સ્ક્રિપ્ટ તરત જ `Thread & Tale Executive Suite` ને એક અલગ નેટિવ Windows એપ્લિકેશન તરીકે ઓપન કરી દેશે.
- તેમાંથી તમે તમારા આખા સ્ટોરનું **Dashboard, Products, Orders, AI Copilot, Inventory અને Settings** મેનેજ કરી શકશો.

---

## 📦 ૨. કોઈપણ બીજા કમ્પ્યુટરમાં Install કરવા માટે Standalone `.exe` Installer બનાવવું:
જો તમારે આ સોફ્ટવેરની `.exe` ઇન્સ્ટોલર ફાઇલ પેનડ્રાઇવમાં લઈને બીજા કોઈપણ PC માં નાખવી હોય:

1. `desktop-app` ફોલ્ડરમાં ટર્મિનલ ઓપન કરો:
   ```powershell
   cd desktop-app
   npm run dist
   ```
2. થોડીક જ ક્ષણોમાં `desktop-app/dist/` ફોલ્ડરની અંદર:
   - **`Thread & Tale Executive Suite Setup 1.0.0.exe`** (Standard Windows Installer)
   - **`Thread & Tale Executive Suite 1.0.0.exe`** (Portable Edition - ડાયરેક્ટ પેનડ્રાઇવથી રન થાય તેવું)
   આ બંને ઇન્સ્ટોલર આપોઆપ જનરેટ થઈ જશે.

---

## ⚡ ૩. ડેસ્કટોપ સોફ્ટવેરની ખાસિયતો:
- **Zero Browser Dependencies**: બ્રાઉઝર ઓપન કર્યા વગર ડાયરેક્ટ નેટિવ ડેસ્કટોપ વિન્ડોમાં ચાલશે.
- **Dual-Mode Sync (Localhost + Live Cloud)**:
  - જ્યારે લોકલ XAMPP ચાલુ હશે ત્યારે સીધું લોકલ ડેટાબેઝ સાથે કનેક્ટ થશે.
  - જો તમે બીજા પીસી પર હોવ જ્યાં XAMPP ન હોય, તો ઉપરના મેનૂમાંથી **`Switch to Cloud Production (Render)`** પર ક્લિક કરતાં જ લાઈવ ક્લાઉડ સ્ટોર લોડ થઈ જશે!
- **Keyboard Shortcuts**:
  - `Ctrl + D`: Dashboard
  - `Ctrl + A`: AI Copilot & Business Insights
  - `Ctrl + R`: Refresh Store Data
  - `F11`: Fullscreen Haute Couture Mode

