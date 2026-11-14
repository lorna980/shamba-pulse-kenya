# ShambaPulse Kenya — Agritech Market Intelligence & Weather Advisory Platform

An integrated web platform built to empower Kenyan smallholder farmers with real-time wholesale crop pricing, 5-day satellite rainfall advisories, direct farm-to-buyer listings, and net harvest profit estimation.

## The Problem
Smallholder farmers in Kenya frequently lose income due to price asymmetry (not knowing prevailing wholesale rates across major markets like Wakulima, Eldoret, and Kongowea), middleman markups, and unexpected post-harvest rainfall damage.

## Key Features
- **Live 5-Day County Weather & Agronomic Advisory:** Integrates the **Open-Meteo REST API** (with automatic offline fallback) to fetch real-time rainfall and temperature forecasts for major Kenyan agricultural hubs and generate actionable farming tips.
- **Wholesale Market Price Grid:** Compares daily crop prices (`Cereals`, `Legumes`, `Tubers`, `Horticulture`) across Kenyan wholesale markets with price-trend indicators and custom crop visuals.
- **Direct Farm-to-Buyer Marketplace:** Enables farmers to upload real photos of harvested produce and connect directly with buyers via one-click **Call** and **WhatsApp** deep links.
- **Harvest Net Profit & Best Market Calculator:** Calculates gross revenue minus transport and farm input expenses across multiple markets to rank the highest-return market automatically.

## Tech Stack
- **Backend:** PHP 8 (PDO, REST API JSON integration, multipart file uploads)
- **Database:** MySQL (3 normalized relational tables with foreign keys)
- **Frontend:** HTML5, Responsive CSS Grid, Custom Vector SVG Crop Graphics

## How to Run Locally
1. Clone this repository into your XAMPP `htdocs` folder (`C:\xampp\htdocs\shamba-pulse-kenya`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `shambapulse_db`, and import `database.sql`.
4. Visit `http://localhost/shamba-pulse-kenya/` in your browser.