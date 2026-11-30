const service = document.getElementById("request-service");
const packageSelect = document.getElementById("request-package");

if (service && packageSelect) {
    const filterPackages = () => {
        const selectedService = service.value;
        for (const option of packageSelect.options) {
            if (!option.value) continue;
            option.hidden = selectedService === "" || option.dataset.serviceId !== selectedService;
            if (option.hidden && option.selected) packageSelect.value = "";
        }
    };

    service.addEventListener("change", filterPackages);
    filterPackages();
}
