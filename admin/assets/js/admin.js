const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
if (menuToggle && sidebar) {
  menuToggle.addEventListener("click", () => sidebar.classList.toggle("open"));
  document.addEventListener("click", (event) => {
    if (
      window.innerWidth <= 760 &&
      sidebar.classList.contains("open") &&
      !sidebar.contains(event.target) &&
      !menuToggle.contains(event.target)
    ) {
      sidebar.classList.remove("open");
    }
  });
}

document.querySelectorAll("[data-table-search]").forEach((field) => {
  field.addEventListener("input", () => {
    const table = document.getElementById(field.dataset.tableSearch);
    if (!table) return;
    const query = field.value.trim().toLocaleLowerCase("id");
    table.querySelectorAll("tbody tr").forEach((row) => {
      row.hidden = !row.textContent.toLocaleLowerCase("id").includes(query);
    });
  });
});
