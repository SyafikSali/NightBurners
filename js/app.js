// NightBurners Client-Side Helpers
document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.getElementById("materialSearch");
    const cards = document.querySelectorAll("[data-material-card]");

    if (searchInput && cards.length > 0) {
        searchInput.addEventListener("input", () => {
            const term = searchInput.value.trim().toLowerCase();
            cards.forEach((card) => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(term) ? "" : "none";
            });
        });
    }
});
