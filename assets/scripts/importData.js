(function () {
    // 1. Najdeme první tabulku na stránce (samotný rozvrh)
    const tabulka = document.querySelector('table');
    if (!tabulka) {
        alert('Nenašel jsem žádnou tabulku s rozvrhem!');
        return;
    }

    const dnyMapa = { po: 1, út: 2, st: 3, čt: 4, pá: 5, so: 6, ne: 7 };
    const nalezeneHodiny = [];
    let aktualniDen = null;

    // 2. Projdeme všechny řádky tabulky
    const radky = tabulka.querySelectorAll('tr');

    radky.forEach((radek) => {
        // Pokud má řádek <th> s názvem dne, aktualizujeme si aktualniDen
        const thDen = radek.querySelector('th.sticky-column');
        if (thDen) {
            const textDne = thDen.textContent.trim().toLowerCase();
            if (dnyMapa[textDne]) {
                aktualniDen = dnyMapa[textDne];
            }
        }

        // Přeskočíme hlavičku tabulky (kde ještě nemáme den)
        if (!aktualniDen) return;

        // 3. Projdeme všechny <td> buňky v řádku (od bloku 0 do 13)
        const bunky = radek.querySelectorAll('td');
        let aktualniBlok = 0;

        bunky.forEach((bunka) => {
            const delkaBloku = parseInt(bunka.getAttribute('colspan') || '1', 10);
            const bTag = bunka.querySelector('b abbr');

            // Pokud je v buňce předmět (není prázdná)
            if (bTag) {
                const nazev = bTag.getAttribute('title')?.trim() || bTag.textContent.trim();
                const zkratka = bTag.textContent.trim();

                const small = bunka.querySelector('small');
                let typ = 'Přednáška';
                let mistnost = '';
                let vyucujici = '';

                if (small) {
                    const smallText = small.textContent;

                    // Typ výuky (cvi / př)
                    if (smallText.includes('cvi')) {
                        typ = 'Cvičení';
                    }

                    // Místnost (všechno na řádku před " - (")
                    const mistnostMatch = smallText.match(/^\s*([^\n]+?)\s*-\s*\(/m);
                    if (mistnostMatch) {
                        mistnost = mistnostMatch[1].trim();
                    }

                    // Vyučující (poslední <abbr> uvnitř <small>)
                    const abbrs = small.querySelectorAll('abbr');
                    if (abbrs.length > 0) {
                        vyucujici = abbrs[abbrs.length - 1].textContent.trim();
                    }
                }

                // Vygenerujeme pole bloků, např. [1, 2] pro WT2 v pondělí
                const bloky = [];
                for (let i = 0; i < delkaBloku; i++) {
                    bloky.push(aktualniBlok + i);
                }

                nalezeneHodiny.push({
                    day: aktualniDen,
                    name: nazev,
                    shortName: zkratka,
                    type: typ,
                    room: mistnost,
                    teacher: vyucujici,
                    blocks: bloky,
                });
            }

            // Posuneme ukazatel bloku o colspan buňky
            aktualniBlok += delkaBloku;
        });
    });

    if (nalezeneHodiny.length === 0) {
        alert('Nepodařilo se najít žádné hodiny.');
        return;
    }

    // 4. Pošleme JSON do Symfony přes skrytý formulář (obejde CORS a zachová přihlášení)
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'https://rozvrh.pospak.me/timetable/import/true'; // <-- Tady si dej svoji IP/doménu
    form.target = '_blank';

    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'timetable';
    input.value = JSON.stringify(nalezeneHodiny);

    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
})();