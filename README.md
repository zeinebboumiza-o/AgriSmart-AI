# 🌱 AgriSmart AI

**Grow smarter. Decide better.**

AgriSmart AI is a web platform that helps farmers in Tunisia manage their whole farm in one place: plots, crops, water, crop health, field work, stocks and training.

Integrated Project, Web Technologies 2A, **ESPRIT School of Engineering**, 2026/2027. Team **KEY UNIT**.

![AgriSmart AI home page](docs/screenshots/home.png)

---

## Who uses it?

| User | What they can do |
|---|---|
| 👨‍🌾 **Farmer** | Manage the farm, report crop problems, plan work, follow stocks, join trainings |
| 🧑‍🔬 **Expert** | Answer farmers' crop problems with advice, receive consultation requests |
| 🛠️ **Admin** | Manage users, validate experts, manage trainings, see reports |

## The modules

| Module | In simple words | Made by |
|---|---|---|
| Users & farms | Create an account, log in, add your farms | Shahine Ettaieb |
| Plots, crops & irrigation | Add plots, plant crops on them, record watering and its cost | Hamza Dridi |
| Crop health | Report a sick crop, get an **AI pre-diagnosis**, receive advice from an expert | Zeineb Boumiza |
| Field work | Plan activities, the resources they need, and the harvests | Ahmed Mokhtar Mhedhbi |
| Stocks | Track seeds, fertilizers and other inputs, with **low-stock alerts** | Shahine Ettaieb |
| Trainings | Find trainings that match your crops and register online | Nesrine Najjar |

## How it all fits together

Everything is linked to the **crop planted on a plot**.

```
Farm → Plot → Planted crop → Crop health (observations and advice)
                           → Field work (activities and harvests)
                           → Training recommendations
Farm → Stocks
```

Example: Karim plants tomatoes on a plot. The tomatoes then appear automatically in the crop health form, in the field work forms and in his training recommendations.

## AI pre-diagnosis

The farmer describes the symptoms of a sick crop. The platform compares them with **23 known diseases** and shows the 3 most likely ones, with a percentage and a first treatment. The expert then gives the final advice.

## Built with

PHP 8 (MVC, OOP, PDO) · MySQL · HTML · CSS · JavaScript · Chart.js · Git & GitHub

Each module was developed on its own Git branch and merged into `main` with pull requests.

## Run it on your computer (XAMPP)

1. Copy the project folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin (http://localhost/phpmyadmin) and import these files, in this order:
   1. `database/install.sql`
   2. `database/demo_data.sql`
   3. `database/seed_demo_travaux.sql`
   4. `database/seed_demo_stocks.sql`
   5. `database/upgrade_maladies_ia.sql`
4. Open http://localhost/FOLDER_NAME/ in your browser.

## Demo accounts

Password for all accounts: `AgriSmart@2026`

| Role | E-mail |
|---|---|
| Admin | admin@agrismart.local |
| Expert | specialiste@agrismart.local |
| Farmer | karim@agrismart.local |

---

*KEY UNIT · ESPRIT School of Engineering · 2026/2027*
