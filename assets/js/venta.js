// La vista previa se calcula en centavos; el servidor vuelve a calcular el total al guardar.
const quantities = document.querySelectorAll('.quantity');
const totalElement = document.querySelector('#total');
const submitButton = document.querySelector('#sale-form button[type="submit"]');
const formatMoney = cents => '$' + (cents / 100).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function updateTotal() {
    let total = 0;
    quantities.forEach(input => {
        const parts = input.dataset.price.split('.');
        const priceCents = Number(parts[0]) * 100 + Number((parts[1] || '').padEnd(2, '0'));
        const quantity = input.validity.valid ? Number(input.value) : 0;
        const subtotal = priceCents * quantity;
        input.closest('tr').querySelector('.subtotal').textContent = formatMoney(subtotal);
        total += subtotal;
    });
    totalElement.textContent = formatMoney(total);
}
quantities.forEach(input => input.addEventListener('input', updateTotal));
updateTotal();
if (submitButton && quantities.length && document.querySelectorAll('#metodo option').length > 1) submitButton.disabled = false;
