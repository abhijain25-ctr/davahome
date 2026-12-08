<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Isolated Autocomplete Diagnostic Test</title>
    <style>
        body {
            margin: 40px;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }

        .test-wrapper {
            width: 500px;
            margin-bottom: 30px;
        }

        .test-input-wrapper {
            position: relative;
            width: 100%;
        }

        .test-label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 16px;
            color: #333333;
        }

        .test-input {
            width: 100%;
            height: 46px;
            padding: 0 12px;
            font-size: 18px;
            box-sizing: border-box;
            border: 2px solid #ccc;
            border-radius: 4px;
        }

        .test-input:focus {
            border-color: #16833B;
            outline: none;
        }

        .test-dropdown {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            width: 100%;
            background: #ffffff;
            border: 2px solid #16833B;
            box-shadow: 0 8px 20px rgba(0,0,0,.2);
            z-index: 999999;
            display: none;
            max-height: 300px;
            overflow-y: auto;
        }

        .test-result {
            display: block;
            padding: 14px;
            background: #ffffff;
            color: #111111;
            border-bottom: 1px solid #dddddd;
            cursor: pointer;
            font-size: 16px;
        }

        .test-result:hover {
            background: #eaf7ef;
        }
    </style>
</head>
<body>

    <h2>DAVAHOME Isolated Autocomplete Test</h2>

    <!-- 1. MEDICINE INPUT -->
    <div class="test-wrapper">
        <label class="test-label" for="testMedicine">Medicine Search</label>
        <div class="test-input-wrapper">
            <input id="testMedicine" class="test-input" type="text" autocomplete="off" placeholder="Type medicine e.g. aug">
            <div id="testMedicineDropdown" class="test-dropdown"></div>
        </div>
    </div>

    <!-- 2. CUSTOMER INPUT -->
    <div class="test-wrapper">
        <label class="test-label" for="testCustomer">Customer Name Search</label>
        <div class="test-input-wrapper">
            <input id="testCustomer" class="test-input" type="text" autocomplete="off" placeholder="Type customer name e.g. jont">
            <div id="testCustomerDropdown" class="test-dropdown"></div>
        </div>
    </div>

    <!-- 3. MOBILE INPUT -->
    <div class="test-wrapper">
        <label class="test-label" for="testMobile">Mobile Number Search</label>
        <div class="test-input-wrapper">
            <input id="testMobile" class="test-input" type="text" autocomplete="off" placeholder="Type mobile e.g. 7413">
            <div id="testMobileDropdown" class="test-dropdown"></div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const medInput = document.getElementById('testMedicine');
    const medBox = document.getElementById('testMedicineDropdown');

    const custInput = document.getElementById('testCustomer');
    const custBox = document.getElementById('testCustomerDropdown');

    const mobileInput = document.getElementById('testMobile');
    const mobileBox = document.getElementById('testMobileDropdown');

    // Medicine Input Listener
    let medTimer = null;
    medInput.addEventListener('input', function() {
        clearTimeout(medTimer);
        const query = this.value.trim();
        if (query.length < 1) {
            medBox.style.display = 'none';
            medBox.innerHTML = '';
            return;
        }

        medTimer = setTimeout(() => {
            fetch(`/billing/search/medicines?q=${encodeURIComponent(query)}&mode=brand`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                const results = Array.isArray(data.results) ? data.results : (Array.isArray(data) ? data : []);
                medBox.innerHTML = '';

                if (!results.length) {
                    medBox.innerHTML = '<div class="test-result">No medicines found</div>';
                } else {
                    results.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'test-result';
                        div.innerHTML = `<strong>${item.product_name || item.name || ''}</strong><br><small style="color:#666;">${item.composition || ''}</small>`;
                        div.addEventListener('click', () => {
                            medInput.value = item.product_name || item.name || '';
                            medBox.style.display = 'none';
                        });
                        medBox.appendChild(div);
                    });
                }
                medBox.style.display = 'block';
            })
            .catch(err => {
                medBox.innerHTML = '<div class="test-result" style="color:red;">Error loading medicines</div>';
                medBox.style.display = 'block';
            });
        }, 150);
    });

    // Customer / Mobile Input Listener Helper
    function attachSearch(inputEl, boxEl) {
        let timer = null;
        inputEl.addEventListener('input', function() {
            clearTimeout(timer);
            const query = this.value.trim();
            if (query.length < 1) {
                boxEl.style.display = 'none';
                boxEl.innerHTML = '';
                return;
            }

            timer = setTimeout(() => {
                fetch(`/billing/search/customers?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    const customers = Array.isArray(data.results) ? data.results : (Array.isArray(data) ? data : []);
                    boxEl.innerHTML = '';

                    if (!customers.length) {
                        boxEl.innerHTML = '<div class="test-result">No customers found</div>';
                    } else {
                        customers.forEach(c => {
                            const div = document.createElement('div');
                            div.className = 'test-result';
                            div.innerHTML = `<strong>${c.name}</strong> - <span style="color:#16833B;">${c.mobile || c.phone || ''}</span>`;
                            div.addEventListener('click', () => {
                                custInput.value = c.name;
                                mobileInput.value = c.mobile || c.phone || '';
                                boxEl.style.display = 'none';
                            });
                            boxEl.appendChild(div);
                        });
                    }
                    boxEl.style.display = 'block';
                })
                .catch(err => {
                    boxEl.innerHTML = '<div class="test-result" style="color:red;">Error loading customers</div>';
                    boxEl.style.display = 'block';
                });
            }, 150);
        });
    }

    attachSearch(custInput, custBox);
    attachSearch(mobileInput, mobileBox);

    // Hide dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!medInput.contains(e.target) && !medBox.contains(e.target)) medBox.style.display = 'none';
        if (!custInput.contains(e.target) && !custBox.contains(e.target)) custBox.style.display = 'none';
        if (!mobileInput.contains(e.target) && !mobileBox.contains(e.target)) mobileBox.style.display = 'none';
    });
});
</script>
</body>
</html>
