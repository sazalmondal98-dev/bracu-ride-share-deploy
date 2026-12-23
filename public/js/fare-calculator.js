/**
 * Bracu Ride Share - Non-Profit Distance-Based Fare Estimator & Cost-Split Calculator
 * Strict 0% profit formula: (Distance / FuelEfficiency * FuelPrice + Toll) / SplitCount
 */
document.addEventListener('DOMContentLoaded', () => {
    const matrixEl = document.getElementById('distance-matrix-data');
    if (!matrixEl) return;

    const distanceMatrix = JSON.parse(matrixEl.textContent || '[]');
    const fuelPricesEl = document.getElementById('fuel-prices-data');
    const defaultFuelPrices = fuelPricesEl ? JSON.parse(fuelPricesEl.textContent || '{}') : {};

    const fromSelect = document.getElementById('calc_from_point');
    const toSelect = document.getElementById('calc_to_point');
    const fuelTypeSelect = document.getElementById('calc_fuel_type');
    const efficiencyInput = document.getElementById('calc_efficiency');
    const fuelPriceInput = document.getElementById('calc_fuel_price');
    const tollInput = document.getElementById('calc_toll');
    const passengersInput = document.getElementById('calc_passengers');
    const includeDriverCheck = document.getElementById('calc_include_driver');

    const routeAlert = document.getElementById('calc_route_alert');
    const outDistance = document.getElementById('out_distance');
    const outFuelUnits = document.getElementById('out_fuel_units');
    const outFuelCost = document.getElementById('out_fuel_cost');
    const outTollCost = document.getElementById('out_toll_cost');
    const outTotalCost = document.getElementById('out_total_cost');
    const outPerPassenger = document.getElementById('out_per_passenger');
    const splitTableBody = document.getElementById('split_breakdown_body');

    function findRoute(fromId, toId) {
        return distanceMatrix.find(
            (r) =>
                (String(r.from_id) === String(fromId) && String(r.to_id) === String(toId)) ||
                (String(r.from_id) === String(toId) && String(r.to_id) === String(fromId))
        );
    }

    if (fuelTypeSelect && fuelPriceInput) {
        fuelTypeSelect.addEventListener('change', () => {
            const price = defaultFuelPrices[fuelTypeSelect.value];
            if (price) {
                fuelPriceInput.value = price;
                recalculate();
            }
        });
    }

    function updateRouteDefaults() {
        const route = findRoute(fromSelect.value, toSelect.value);
        if (route && tollInput) {
            tollInput.value = route.default_toll_bdt;
        }
        recalculate();
    }

    function recalculate() {
        const fromId = fromSelect ? fromSelect.value : null;
        const toId = toSelect ? toSelect.value : null;
        const route = findRoute(fromId, toId);

        if (!route) {
            if (routeAlert) {
                routeAlert.classList.remove('d-none');
                routeAlert.textContent =
                    fromId === toId
                        ? 'Pickup and drop-off points must be different.'
                        : 'No predefined distance matrix entry found for this pair yet. Select a BRACU campus gate as destination.';
            }
            if (outDistance) outDistance.textContent = '--';
            if (outPerPassenger) outPerPassenger.textContent = '--';
            return;
        }

        if (routeAlert) routeAlert.classList.add('d-none');

        const distance = parseFloat(route.distance_km);
        const efficiency = Math.max(1, parseFloat(efficiencyInput?.value || 12));
        const fuelPrice = Math.max(0, parseFloat(fuelPriceInput?.value || 135));
        const toll = Math.max(0, parseFloat(tollInput?.value || 0));
        const passengers = Math.max(1, parseInt(passengersInput?.value || 1, 10));
        const includeDriver = includeDriverCheck ? includeDriverCheck.checked : false;

        const fuelUnits = distance / efficiency;
        const fuelCost = fuelUnits * fuelPrice;
        const totalCost = fuelCost + toll;
        const divisor = includeDriver ? passengers + 1 : passengers;
        const perPassenger = totalCost / divisor;

        if (outDistance) outDistance.textContent = `${distance.toFixed(2)} km`;
        if (outFuelUnits) outFuelUnits.textContent = `${fuelUnits.toFixed(2)} L/m³`;
        if (outFuelCost) outFuelCost.textContent = `৳${fuelCost.toFixed(2)}`;
        if (outTollCost) outTollCost.textContent = `৳${toll.toFixed(2)}`;
        if (outTotalCost) outTotalCost.textContent = `৳${totalCost.toFixed(2)}`;
        if (outPerPassenger) outPerPassenger.textContent = `৳${perPassenger.toFixed(2)}`;

        if (splitTableBody) {
            splitTableBody.innerHTML = '';
            for (let p = 1; p <= 4; p++) {
                const d = includeDriver ? p + 1 : p;
                const share = totalCost / d;
                const activeClass = p === passengers ? 'table-primary fw-bold' : '';
                splitTableBody.innerHTML += `
                    <tr class="${activeClass}">
                        <td>${p} Passenger${p > 1 ? 's' : ''}${includeDriver ? ' + Driver' : ''}</td>
                        <td>৳${totalCost.toFixed(2)}</td>
                        <td class="text-success">৳${share.toFixed(2)} / person</td>
                        <td><span class="badge badge-nonprofit">৳0.00 Profit</span></td>
                    </tr>
                `;
            }
        }
    }

    if (fromSelect) fromSelect.addEventListener('change', updateRouteDefaults);
    if (toSelect) toSelect.addEventListener('change', updateRouteDefaults);
    [efficiencyInput, fuelPriceInput, tollInput, passengersInput, includeDriverCheck].forEach((el) => {
        if (el) el.addEventListener('input', recalculate);
        if (el) el.addEventListener('change', recalculate);
    });

    recalculate();
});
