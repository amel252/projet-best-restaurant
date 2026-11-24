
document.addEventListener('DOMContentLoaded', function () {

    const summary = document.getElementById('order-summary');

    if (!summary) {
        return;
    }

    const peopleInput = document.querySelector(
        '[name$="[numberOfPeople]"]'
    );

    if (!peopleInput) {
        return;
    }

    const basePrice = parseFloat(summary.dataset.basePrice);
    const minimumPeople = parseInt(summary.dataset.minPeople, 10);
    const deliveryPrice = parseFloat(summary.dataset.deliveryPrice);

    const subtotalElement = document.getElementById('summary-subtotal');
    const discountElement = document.getElementById('summary-discount');
    const deliveryElement = document.getElementById('summary-delivery');
    const totalElement = document.getElementById('summary-total');

    const formatPrice = function (price) {
        return price.toLocaleString('fr-FR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' €';
    };

    function updateSummary() {

        const numberOfPeople = parseInt(peopleInput.value, 10);

        if (
            !Number.isFinite(numberOfPeople) ||
            numberOfPeople < minimumPeople
        ) {
            subtotalElement.textContent = formatPrice(0);
            discountElement.textContent = '- ' + formatPrice(0);
            deliveryElement.textContent = formatPrice(deliveryPrice);
            totalElement.textContent = formatPrice(deliveryPrice);
            return;
        }

        // Calcul du prix par personne
        const pricePerPerson = basePrice / minimumPeople;

        // Calcul du sous-total
        const subtotal = pricePerPerson * numberOfPeople;

        // Réduction de 10 % à partir de minimum + 5 personnes
        let discount = 0;

        if (numberOfPeople >= minimumPeople + 5) {
            discount = subtotal * 0.10;
        }

        // Frais fixes provisoires
        const total = subtotal - discount + deliveryPrice;

        // Actualisation du récapitulatif
        subtotalElement.textContent = formatPrice(subtotal);
        discountElement.textContent = '- ' + formatPrice(discount);
        deliveryElement.textContent = formatPrice(deliveryPrice);
        totalElement.textContent = formatPrice(total);
    }

    // Écoute les modifications du nombre de personnes
    peopleInput.addEventListener('input', updateSummary);
    peopleInput.addEventListener('change', updateSummary);

    // Calcul initial
    updateSummary();

});
