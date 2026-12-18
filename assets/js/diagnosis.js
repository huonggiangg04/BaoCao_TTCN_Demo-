(function () {
    "use strict";

    const form = document.getElementById("diagnosisForm");
    if (!form) return;

    const activePartInput = document.getElementById("activePlantPart");
    const partInputs = Array.from(form.querySelectorAll("[data-part-input]"));
    const partTargets = Array.from(form.querySelectorAll("[data-plant-part]"));
    const partControls = Array.from(document.querySelectorAll("[data-part-control]"));
    const symptomGroups = Array.from(form.querySelectorAll("[data-symptom-part]"));
    const symptomPreview = document.getElementById("symptomImagePreview");
    const selectedCount = form.querySelector("[data-selected-count]");
    const activePartHint = document.getElementById("activePartHint");
    const partLabels = { leaf: "Lá", stem: "Thân", flower: "Hoa", fruit: "Quả", root: "Rễ", whole_plant: "Toàn cây" };

    function chosenSymptoms() {
        const chosen = new Map();
        form.querySelectorAll('input[name="symptoms[]"]:checked').forEach(function (checkbox) {
            if (!chosen.has(checkbox.value)) chosen.set(checkbox.value, checkbox.dataset);
        });
        return chosen;
    }

    function makeEmptyPreview() {
        const empty = document.createElement("div");
        empty.className = "symptom-image-empty";
        const icon = document.createElement("span");
        icon.setAttribute("aria-hidden", "true");
        icon.textContent = "⌕";
        const title = document.createElement("h2");
        title.textContent = "Hình minh họa triệu chứng";
        const note = document.createElement("p");
        note.textContent = "Ảnh sẽ xuất hiện tại đây khi bạn chọn dấu hiệu.";
        empty.append(icon, title, note);
        return empty;
    }

    function updateSymptomPreview() {
        if (!symptomPreview) return;
        const selected = chosenSymptoms();
        if (selectedCount) selectedCount.textContent = selected.size + " triệu chứng đã chọn";
        symptomGroups.forEach(function (group) {
            const checkedCount = group.querySelectorAll('.diagnosis-symptom-group__options input[name="symptoms[]"]:checked').length;
            const totalCount = group.querySelectorAll('.diagnosis-symptom-group__options input[name="symptoms[]"]').length;
            const countLabel = group.querySelector("[data-part-symptom-count]");
            if (countLabel) countLabel.textContent = checkedCount + " đã chọn · " + totalCount + " dấu hiệu";
        });
        symptomPreview.replaceChildren();
        if (selected.size === 0) {
            symptomPreview.append(makeEmptyPreview());
            return;
        }

        const section = document.createElement("section");
        section.className = "symptom-image-results";
        section.setAttribute("aria-labelledby", "selected-symptoms-title");
        const heading = document.createElement("div");
        heading.className = "symptom-image-results__heading";
        const headingText = document.createElement("div");
        const eyebrow = document.createElement("span");
        eyebrow.className = "eyebrow";
        eyebrow.textContent = "HÌNH ẢNH ĐỐI CHIẾU";
        const title = document.createElement("h2");
        title.id = "selected-symptoms-title";
        title.textContent = "Triệu chứng đã chọn";
        headingText.append(eyebrow, title);
        const count = document.createElement("span");
        count.textContent = selected.size + " dấu hiệu";
        heading.append(headingText, count);

        const grid = document.createElement("div");
        grid.className = "symptom-image-grid";
        selected.forEach(function (data) {
            const card = document.createElement("article");
            card.className = "symptom-image-card";
            const visual = document.createElement("div");
            visual.className = "symptom-image-card__visual";
            if (data.symptomImage) {
                const image = document.createElement("img");
                image.src = data.symptomImage;
                image.alt = "Ảnh minh họa triệu chứng: " + data.symptomName;
                image.loading = "lazy";
                visual.append(image);
            } else {
                const placeholder = document.createElement("span");
                placeholder.className = "symptom-image-card__placeholder";
                placeholder.setAttribute("aria-hidden", "true");
                placeholder.textContent = "🍃";
                const missing = document.createElement("span");
                missing.className = "symptom-image-card__missing";
                missing.textContent = "Chưa có ảnh minh họa";
                visual.append(placeholder, missing);
            }
            const body = document.createElement("div");
            body.className = "symptom-image-card__body";
            const name = document.createElement("h3");
            name.textContent = data.symptomName;
            body.append(name);
            if (data.symptomPartLabel) {
                const part = document.createElement("span");
                part.textContent = data.symptomPartLabel;
                body.append(part);
            }
            if (data.symptomDescription) {
                const description = document.createElement("p");
                description.textContent = data.symptomDescription;
                body.append(description);
            }
            card.append(visual, body);
            grid.append(card);
        });
        section.append(heading, grid);
        symptomPreview.append(section);
    }

    // Đồng bộ các vùng chọn trên cây, nút bộ phận và nhóm triệu chứng đang hiển thị.
    function renderSelectedParts(activePart) {
        const selectedParts = new Set(partInputs.filter(function (input) { return input.checked; }).map(function (input) { return input.dataset.partInput; }));
        if (activePartInput) activePartInput.value = activePart && selectedParts.has(activePart) ? activePart : (selectedParts.values().next().value || "");
        if (activePartHint) {
            const labels = Array.from(selectedParts).map(function (part) { return partLabels[part] || part; });
            activePartHint.textContent = labels.length
                ? "Chỉ hiển thị triệu chứng của bộ phận đã chọn."
                : "Chọn một hoặc nhiều bộ phận để xem các dấu hiệu tương ứng.";
        }
        const prompt = form.querySelector(".diagnosis-part-prompt");
        if (prompt) prompt.hidden = selectedParts.size > 0;
        symptomGroups.forEach(function (group) {
            group.hidden = !selectedParts.has(group.dataset.symptomPart);
        });
        partTargets.forEach(function (target) {
            const selected = selectedParts.has(target.dataset.plantPart);
            target.classList.toggle("is-active", Boolean(activePart) && target.dataset.plantPart === activePart);
            target.classList.toggle("is-selected", selected);
            target.setAttribute("aria-pressed", selected ? "true" : "false");
        });
        partControls.forEach(function (control) {
            const selected = selectedParts.has(control.dataset.partControl);
            control.classList.toggle("is-active", selected);
            control.setAttribute("aria-pressed", selected ? "true" : "false");
        });
    }

    // Giữ triệu chứng đã chọn nếu một bộ phận khác cũng đang sử dụng triệu chứng đó.
    function clearSymptomsForPart(part) {
        const group = symptomGroups.find(function (item) { return item.dataset.symptomPart === part; });
        if (!group) return;
        group.querySelectorAll('input[name="symptoms[]"]').forEach(function (symptom) {
            if (!symptom.checked) return;
            const sameSymptomInSelectedPart = symptomGroups.some(function (otherGroup) {
                if (otherGroup.dataset.symptomPart === part || !partInputs.some(function (input) {
                    return input.checked && input.dataset.partInput === otherGroup.dataset.symptomPart;
                })) return false;
                return Boolean(otherGroup.querySelector('input[name="symptoms[]"][value="' + symptom.value + '"]'));
            });
            if (!sameSymptomInSelectedPart) {
                form.querySelectorAll('input[name="symptoms[]"][value="' + symptom.value + '"]').forEach(function (duplicate) {
                    duplicate.checked = false;
                });
            }
        });
    }

    // Bật hoặc tắt một bộ phận khi người dùng chọn trên hình cây hoặc bằng nút.
    function togglePart(part) {
        const checkbox = partInputs.find(function (input) { return input.dataset.partInput === part; });
        if (!checkbox) return;
        checkbox.checked = !checkbox.checked;
        if (!checkbox.checked) clearSymptomsForPart(part);
        renderSelectedParts(part);
        updateSymptomPreview();
    }

    function handlePartActivation(event) {
        const target = event.target.closest("[data-plant-part], [data-part-control]");
        if (!target) return;
        event.preventDefault();
        togglePart(target.dataset.plantPart || target.dataset.partControl);
    }

    partTargets.forEach(function (target) {
        target.addEventListener("click", handlePartActivation);
        target.addEventListener("keydown", function (event) {
            if (event.key === "Enter" || event.key === " ") handlePartActivation(event);
        });
    });
    partControls.forEach(function (control) {
        control.addEventListener("click", handlePartActivation);
    });
    partInputs.forEach(function (input) {
        input.addEventListener("change", function () {
            if (!input.checked) clearSymptomsForPart(input.dataset.partInput);
            renderSelectedParts(input.dataset.partInput);
            updateSymptomPreview();
        });
    });
    form.querySelectorAll('input[name="symptoms[]"]').forEach(function (checkbox) {
        checkbox.addEventListener("change", function () {
            form.querySelectorAll('input[name="symptoms[]"][value="' + checkbox.value + '"]').forEach(function (duplicate) {
                duplicate.checked = checkbox.checked;
            });
            updateSymptomPreview();
        });
    });
    form.addEventListener("submit", function (event) {
        if (chosenSymptoms().size === 0) {
            event.preventDefault();
            window.alert("Hãy chọn ít nhất một triệu chứng trước khi tra cứu.");
        }
    });

    updateSymptomPreview();
    const initialPart = activePartInput && activePartInput.value;
    renderSelectedParts(initialPart);
})();
