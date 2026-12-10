if (localStorage.getItem("lessons")) {
    if (confirm("Máš neuložený import předmětů! Pokud se teď odhlásíš, po příštím přihlášení budeš muset předměty importovat znovu. \nOpravdu se chceš odhlásit?")) {
        window.location.href = successPath;
    }
} else {
    window.location.href = successPath;
}

(function () { if (localStorage.getItem('lessons')) { if (confirm('Máš neuložený import předmětů! Pokud se teď odhlásíš, po příštím přihlášení budeš muset předměty importovat znovu.\nOpravdu se chceš odhlásit?')) { window.location.href = successPath; } } else { window.location.href = successPath; } })();