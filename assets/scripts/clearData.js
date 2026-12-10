$("#clear").css("cursor","pointer")
$("#clear").click(function () {

    if (confirm("Opravdu chceš vymazat náhledová data z rozvrhu?")) {
        localStorage.removeItem("lessons")
        window.location.reload();
    }
})