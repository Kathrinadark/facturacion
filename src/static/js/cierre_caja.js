document.addEventListener("DOMContentLoaded", () => {
    const botones = document.querySelectorAll(".btn-ver-productos");
    botones.forEach(boton => {
        boton.addEventListener("click", () => {
            const id = boton.getAttribute("data-target");
            const elemento = document.getElementById(id);
            if (!elemento) return;
            if (elemento.style.display === "none" || elemento.style.display === "") {
                elemento.style.display = "block";
                boton.textContent = "🔽 Ocultar productos vendidos";
            } else {
                elemento.style.display = "none";
                boton.textContent = "🧾 Ver productos vendidos";
            }
        });
    });
});
