document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.getElementById('distinte-tbody');
    let rowIndex = tbody.rows.length;

    function updateGiroProv(row) {
        const scaricoSelect = row.querySelector('.scarico-select');
        const giroInput = row.querySelector('.giro-input');
        const provInput = row.querySelector('.prov-input');
        if (scaricoSelect.selectedIndex > 0) {
            const selectedOption = scaricoSelect.options[scaricoSelect.selectedIndex];
            giroInput.value = selectedOption.getAttribute('data-giro');
            provInput.value = selectedOption.getAttribute('data-prov');
        } else {
            giroInput.value = '';
            provInput.value = '';
        }
    }
    
    function createNewRow() {
        const newRow = tbody.rows[0].cloneNode(true);
        newRow.querySelectorAll('input, select').forEach(input => {
            input.name = input.name.replace(/\[\d+\]/, '[' + rowIndex + ']');
            if (input.type === 'date') {} 
            else if (input.tagName.toLowerCase() === 'select') { input.value = ''; }
            else if (input.type === 'number') { input.value = '0'; }
            else { input.value = ''; }
        });
        
        const removeCell = newRow.cells[newRow.cells.length - 1];
        removeCell.innerHTML = '<button type="button" class="btn btn-danger btn-sm remove-row-btn">X</button>';
        
        tbody.appendChild(newRow);
        rowIndex++;
        return newRow;
    }

    tbody.addEventListener('change', event => {
        if (event.target.classList.contains('scarico-select')) {
            updateGiroProv(event.target.closest('tr'));
        }
    });
    
    tbody.addEventListener('click', event => {
        if (event.target.classList.contains('remove-row-btn')) {
            if (tbody.rows.length > 1) {
                event.target.closest('tr').remove();
            }
        }
    });

    document.getElementById('add-row-btn').addEventListener('click', createNewRow);

    const preloadBtn = document.getElementById('preload-btn');
    if (preloadBtn) {
        const preloadScaricoSelect = document.getElementById('preload-scarico');
        const preloadRowsCount = document.getElementById('preload-rows-count');

        preloadBtn.addEventListener('click', function() {
            const selectedScaricoId = preloadScaricoSelect.value;
            const rowsToCreate = parseInt(preloadRowsCount.value, 10);

            if (!selectedScaricoId) {
                alert('Per favore, seleziona una destinazione da pre-caricare.');
                return;
            }
            if (isNaN(rowsToCreate) || rowsToCreate < 1) {
                alert('Per favore, inserisci un numero valido di righe.');
                return;
            }

            tbody.innerHTML = '';
            rowIndex = 0;

            for (let i = 0; i < rowsToCreate; i++) {
                const newRow = createNewRow();
                const scaricoSelectInRow = newRow.querySelector('.scarico-select');
                scaricoSelectInRow.value = selectedScaricoId;
                updateGiroProv(newRow);
            }
        });
    }
});