# VŠPJ Timetable Manager

Webová aplikace pro přehlednou správu školního rozvrhu studentů VŠPJ postavená na frameworku **Symfony**. Slouží jako moderní a mobilně přívětivá nadstavba nad daty ze školního ISu s podporou importu, inline editace, Drag & Drop přesouvání hodin a živého sledování průběhu výuky.

* **['Odkaz na projekt']('Odkaz na projekt') :** že by naopak? 
* **Uživatelská a projektová dokumentace:** https://rozvrh.pospak.me/docs.

## Použité technologie

* **Backend:** PHP 8.x, Symfony v8.1, Doctrine ORM v3.3
* **Databáze:** MariaDB
* **Frontend:** Twig, CSS3, JavaScript / jQuery (AJAX, HTML5 Drag & Drop)

## Struktura projektu

* `src/Entity/` – Databázové entity (`User`, `Timetable`, `Lessons`, `Hodina`).
* `src/Controller/` – Řízení pohledů (hlavní rozvrh, archiv, profil, dokumentace), import z ISu a zabezpečené AJAX endpointy pro CRUD operace a Drag & Drop (`edit`, `delete`, `move`).
* `src/Repository/` – Doctrine repozitáře pro dotazování do databáze.
* `templates/` – Twig šablony (základní layout, desktopová mřížka i mobilní kartové zobrazení, formuláře, profil).
* `public/` *(příp. `assets/`)* – Kaskádové styly (responzivní design, progress překryvy) a klientská JS logika (Drag & Drop včetně výpočtu `colspan` offsetu, plovoucí tooltip, živý odpočet hodin).
* `config/packages/` – Konfigurace frameworku (včetně zabezpečení a izolovaného ukládání PHP sessions) a Doctrine.

## Lokální spuštění

1. **Naklonování repozitáře a instalace závislostí:**
   ```bash
   git clone https://github.com/pospak/rozvrh-app
   cd rozvrh-app
   composer install