
(function () {
    const temaTersimpan = localStorage.getItem("savora-theme") || "dark";

    document.documentElement.setAttribute("data-theme", temaTersimpan);

    document.addEventListener("DOMContentLoaded", function () {
        const tombolTema = document.querySelectorAll(".theme-toggle");

        function perbaruiTombol() {
            const tema = document.documentElement.getAttribute("data-theme");

            tombolTema.forEach(function (tombol) {
                tombol.textContent = tema === "dark"
                    ? "☀️ Light Mode"
                    : "🌙 Dark Mode";
            });
        }

        tombolTema.forEach(function (tombol) {
            tombol.addEventListener("click", function () {
                const temaSekarang =
                    document.documentElement.getAttribute("data-theme");

                const temaBaru = temaSekarang === "dark" ? "light" : "dark";

                document.documentElement.setAttribute("data-theme", temaBaru);
                localStorage.setItem("savora-theme", temaBaru);

                perbaruiTombol();
            });
        });

        perbaruiTombol();
    });
})();
