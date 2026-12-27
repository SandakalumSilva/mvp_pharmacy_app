$(document).ready(function () {
    const table = $("#purchaseTable");
    const routes = {
        add: table.data("add-url"),
        view: table.data("view-url"),
        edit: table.data("edit-url"),
        update: table.data("update-url"),
        delete: table.data("delete-url"),
        products: table.data("products-url"),
        batches: table.data("batches-url"),
    };

    function routeUrl(template, id) {
        return template.replace(":id", encodeURIComponent(id));
    }
    function openModal(selector) { $(selector).removeClass("hidden").addClass("flex"); }
    function closeModal(selector) { $(selector).addClass("hidden").removeClass("flex"); }
    function clearErrors(formSelector) {
        $(formSelector).find("span").filter(function () { return /_error$/.test($(this).attr("class") || ""); }).text("");
    }
    function ajaxHeaders() {
        return { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"), Accept: "application/json" };
    }
    function displayValue(value) { return value || "—"; }
    function money(value) {
        const n = Number(value || 0);
        const abs = Math.abs(n).toFixed(2);
        return (n < 0 ? "-$" : "$") + abs;
    }
    function n2(v) { const n = parseFloat(v); return Number.isFinite(n) ? n : 0; }
    function n3(v) { const n = parseFloat(v); return Number.isFinite(n) ? n : 0; }

    function handleAjaxError(xhr, formSelector) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            const errorMessages = [];
            $.each(xhr.responseJSON.errors, function (key, value) {
                if (formSelector) {
                    const keyClass = key.replace(/\./g, "_");
                    $(formSelector + " ." + keyClass + "_error").text(value[0]);
                    // also try base key (items)
                    const base = key.split(".")[0];
                    $(formSelector + " ." + base + "_error").text(value[0]);
                }
                errorMessages.push(value[0]);
            });
            errorMessages.slice(0, 4).forEach(function (message, index) {
                setTimeout(function () { notyf.error(message); }, index * 700);
            });
            return;
        }
        if (xhr.status === 403) notyf.error(xhr.responseJSON?.message || "You do not have permission to perform this action.");
        else if (xhr.status === 404) notyf.error(xhr.responseJSON?.message || "Purchase not found.");
        else if (xhr.status === 409) notyf.error(xhr.responseJSON?.message || "This purchase cannot be modified.");
        else notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
    }

    // ---------- Item rows ----------
    function recalcRow($row) {
        const qty = n3($row.find(".item-qty").val());
        const cost = n2($row.find(".item-cost").val());
        const disc = n2($row.find(".item-discount").val());
        const tax = n2($row.find(".item-tax").val());
        const gross = Math.max(0, qty * cost);
        const line = Math.max(0, gross - disc + tax);
        $row.find(".item-gross").text(money(gross));
        $row.find(".item-line-total").text(money(line));
        $row.data("gross", gross).data("line", line).data("discount", disc).data("tax", tax);
    }

    function recalcTotals(prefix) {
        let subtotal = 0, discount = 0, tax = 0;
        $(`#${prefix}PurchaseItemsBody tr.purchase-item-row`).each(function () {
            const $row = $(this);
            recalcRow($row);
            subtotal += n2($row.data("gross"));
            discount += n2($row.data("discount"));
            tax += n2($row.data("tax"));
        });
        const total = Math.max(0, subtotal - discount + tax);
        // Paid amount is derived solely from payment records; never trusted from the purchase form.
        const paid = Math.abs(n2(String($(`#${prefix}_paid_amount_display`).text()).replace(/[^0-9.-]/g, '')));
        const rawBalance = total - paid;
        const balance = Math.max(0, rawBalance);
        $(`#${prefix}_subtotal_preview`).text(money(subtotal));
        $(`#${prefix}_discount_preview`).text(money(discount));
        $(`#${prefix}_tax_preview`).text(money(tax));
        $(`#${prefix}_total_preview`).text(money(total));
        $(`#${prefix}_balance_preview`).text(money(balance)).toggleClass('text-red-600', rawBalance < 0);
        $(`#${prefix}_paid_balance`).text("Paid: " + money(paid) + " — Balance: " + money(balance) + (rawBalance < 0 ? " (exceeds total)" : ""))
            .toggleClass('text-red-600', rawBalance < 0);
        return { subtotal, discount, tax, total, paid, balance, rawBalance };
    }

    function renumberRows(bodySelector) {
        $(bodySelector + " tr.purchase-item-row").each(function (i) {
            $(this).find(".item-row-no").text(i + 1);
            $(this).find("[data-name]").each(function () {
                const name = $(this).data("name");
                $(this).attr("name", `items[${i}][${name}]`);
            });
        });
    }

    function productSearchDropdown($row, keyword) {
        const $dropdown = $row.find(".product-results");
        $.get(routes.products, { q: keyword || "" }, function (res) {
            const items = res.data || [];
            if (!items.length) {
                $dropdown.html('<div class="px-3 py-2 text-sm text-gray-500">No active products found.</div>').removeClass("hidden");
                return;
            }
            const html = items.map(p => `
                <button type="button" class="product-pick block w-full px-3 py-2 text-left text-sm hover:bg-blue-50"
                    data-id="${p.id}" data-label="${escapeHtml(p.label || p.name)}" data-sku="${escapeHtml(p.sku || '')}">
                    <div class="font-medium text-gray-800">${escapeHtml(p.name)}</div>
                    <div class="text-xs text-gray-500">${escapeHtml(p.sku || 'No SKU')}${p.unit ? ' • ' + escapeHtml(p.unit.short_name || p.unit.name || '') : ''}</div>
                </button>`).join("");
            $dropdown.html(html).removeClass("hidden");
        });
    }

    function escapeHtml(str) {
        return String(str ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function loadBatches($row, productId, selectedBatchId, includeAll) {
        const $select = $row.find(".item-batch-select");
        const $hint = $row.find(".item-batch-hint");
        if (!productId) {
            $select.html('<option value="">Select product first</option>');
            $hint.text('Select a product to load related batches.');
            return;
        }
        $select.html('<option value="">Loading batches...</option>');
        $hint.text('Loading batches...');
        $.get(routeUrl(routes.batches, productId), { include_all: includeAll ? 1 : 0 }, function (res) {
            const batches = res.data || [];
            let options = '<option value="">No batch</option>';
            batches.forEach(function (b) {
                const label = `${b.batch_number}${b.expiry_date_display ? ' (Exp: ' + b.expiry_date_display + ')' : ' (No expiry)'}`;
                const selected = String(selectedBatchId || '') === String(b.id) ? ' selected' : '';
                options += `<option value="${b.id}" data-purchase-price="${escapeHtml(b.purchase_price || '')}"${selected}>${escapeHtml(label)}</option>`;
            });
            if (selectedBatchId && !batches.some(b => String(b.id) === String(selectedBatchId))) {
                const existingLabel = $row.data('existing-batch-label') || ('Batch #' + selectedBatchId);
                options += `<option value="${selectedBatchId}" selected>${escapeHtml(existingLabel)} (current)</option>`;
            }
            $select.html(options);
            if (batches.length === 0 && !selectedBatchId) {
                $select.html('<option value="">No active batches for this product</option>');
                $hint.text('No active/non-expired batches found for this product.');
            } else {
                $hint.text(batches.length + ' batch(es) available.');
            }
        }).fail(function () {
            $select.html('<option value="">Failed to load batches</option>');
            $hint.text('Could not load batches.');
        });
    }

    function makeRow(prefix, item, index) {
        const isEdit = prefix === "edit";
        const received = n3(item?.received_quantity);
        const locked = isEdit && received > 0;
        const productLabel = item ? [item.product_name, item.product_sku ? '(' + item.product_sku + ')' : ''].filter(Boolean).join(' ') : '';
        const row = $(`
            <tr class="purchase-item-row align-top" data-item-id="${item?.id || ''}" data-existing-batch-label="${escapeHtml(item?.batch_number || '')}">
                <td class="px-3 py-2 text-gray-500 item-row-no">${index + 1}</td>
                <td class="px-3 py-2 min-w-[240px]">
                    <input type="hidden" class="item-id" data-name="id" value="${item?.id || ''}">
                    <input type="hidden" class="item-product-id" data-name="product_id" value="${item?.product_id || ''}">
                    <div class="relative">
                        <input type="text" class="item-product-search w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            placeholder="Search product name/SKU..." value="${escapeHtml(productLabel)}" ${locked ? 'readonly' : ''}>
                        <div class="product-results absolute z-20 mt-1 hidden max-h-48 w-full overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg"></div>
                    </div>
                    <div class="mt-1 text-xs text-gray-500 item-product-meta">${item?.product_unit ? escapeHtml(item.product_unit) : ''}</div>
                </td>
                <td class="px-3 py-2 min-w-[220px]">
                    <select class="item-batch-select w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" data-name="produt_batch_id" ${locked ? 'disabled' : ''}>
                        <option value="">Select product first</option>
                    </select>
                    <div class="item-batch-hint mt-1 text-xs text-gray-500">Select a product to load related batches.</div>
                    ${locked ? `<input type="hidden" data-name="produt_batch_id" value="${item?.produt_batch_id || ''}">` : ''}
                </td>
                <td class="px-3 py-2 min-w-[100px]">
                    <input type="number" step="0.001" min="0.001" class="item-qty w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" data-name="quantity" value="${item?.quantity ?? '1.000'}">
                </td>
                ${isEdit ? `<td class="px-3 py-2 text-sm text-gray-600 min-w-[80px]"><span class="item-received-display">${Number(received).toFixed(3)}</span></td>` : ''}
                <td class="px-3 py-2 min-w-[120px]">
                    <input type="number" step="0.01" min="0" class="item-cost w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" data-name="unit_cost" value="${item?.unit_cost ?? '0.00'}">
                </td>
                <td class="px-3 py-2 text-sm text-gray-700 min-w-[90px]"><span class="item-gross">$0.00</span></td>
                <td class="px-3 py-2 min-w-[110px]">
                    <input type="number" step="0.01" min="0" class="item-discount w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" data-name="discount_amount" value="${item?.discount_amount ?? '0.00'}">
                </td>
                <td class="px-3 py-2 min-w-[100px]">
                    <input type="number" step="0.01" min="0" class="item-tax w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" data-name="tax_amount" value="${item?.tax_amount ?? '0.00'}">
                </td>
                <td class="px-3 py-2 text-sm font-medium text-gray-900 min-w-[100px]"><span class="item-line-total">$0.00</span></td>
                <td class="px-3 py-2 text-right min-w-[80px]">
                    ${locked
                        ? '<span class="text-xs text-amber-600">Received</span>'
                        : '<button type="button" class="remove-purchase-item rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100">Remove</button>'}
                </td>
            </tr>
        `);

        // preload batches when editing existing item
        if (item?.product_id) {
            loadBatches(row, item.product_id, item.produt_batch_id || item.batch_id, isEdit);
        }
        return row;
    }

    function addRow(prefix, item) {
        const body = `#${prefix}PurchaseItemsBody`;
        const index = $(body + " tr.purchase-item-row").length;
        const $row = makeRow(prefix, item || null, index);
        $(body).append($row);
        renumberRows(body);
        recalcTotals(prefix);
    }

    function clearItems(prefix) {
        $(`#${prefix}PurchaseItemsBody`).empty();
        recalcTotals(prefix);
    }

    function collectPayload(prefix) {
        const form = $(`#purchase${prefix === 'add' ? 'Add' : 'Edit'}Form`);
        const data = {};
        form.serializeArray().forEach(({ name, value }) => {
            // collect simple fields; items handled separately
            if (name.startsWith('items[')) return;
            data[name] = value;
        });

        const items = [];
        $(`#${prefix}PurchaseItemsBody tr.purchase-item-row`).each(function () {
            const $row = $(this);
            const item = {};
            $row.find('[data-name]').each(function () {
                const key = $(this).data('name');
                if (this.tagName === 'SELECT' && this.disabled) return; // hidden duplicate carries value for locked
                item[key] = $(this).val();
            });
            // handle disabled batch select (locked) - hidden input already added
            $row.find('input[type="hidden"][data-name]').each(function () {
                const key = $(this).data('name');
                if (item[key] === undefined || item[key] === '') item[key] = $(this).val();
            });
            // normalize empty strings
            Object.keys(item).forEach(k => { if (item[k] === '') item[k] = null; });
            if (item.product_id) items.push(item);
        });
        data.items = items;
        // Header totals and paid_amount are always computed by the server from items and payment records.
        delete data.subtotal; delete data.discount_amount; delete data.tax_amount; delete data.paid_amount;
        return data;
    }

    // Product search handlers (delegated)
    $(document).on('input', '.item-product-search', function () {
        const $row = $(this).closest('tr');
        if ($(this).prop('readonly')) return;
        const q = $(this).val().trim();
        $row.find('.item-product-id').val('');
        $row.find('.item-product-meta').text('');
        $row.find('.item-batch-select').html('<option value="">Select product first</option>');
        $row.find('.item-batch-hint').text('Select a product to load related batches.');
        clearTimeout($row.data('searchTimer'));
        const timer = setTimeout(() => productSearchDropdown($row, q), 250);
        $row.data('searchTimer', timer);
    });
    $(document).on('focus', '.item-product-search', function () {
        const $row = $(this).closest('tr');
        if ($(this).prop('readonly')) return;
        productSearchDropdown($row, $(this).val().trim());
    });
    $(document).on('click', '.product-pick', function () {
        const $btn = $(this);
        const $row = $btn.closest('tr');
        $row.find('.item-product-id').val($btn.data('id'));
        $row.find('.item-product-search').val($btn.data('label'));
        $row.find('.item-product-meta').text($btn.data('sku') ? 'SKU: ' + $btn.data('sku') : '');
        $row.find('.product-results').addClass('hidden').empty();
        loadBatches($row, $btn.data('id'), null, false);
        // reset cost when product changes? keep as-is
        const prefix = $row.closest('tbody').attr('id').startsWith('edit') ? 'edit' : 'add';
        recalcTotals(prefix);
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.item-product-search, .product-results').length) {
            $('.product-results').addClass('hidden');
        }
    });
    $(document).on('change', '.item-batch-select', function () {
        const $row = $(this).closest('tr');
        const price = $(this).find(':selected').data('purchase-price');
        if (price !== undefined && price !== '' && n2($row.find('.item-cost').val()) === 0) {
            $row.find('.item-cost').val(Number(price).toFixed(2));
        }
        const prefix = $row.closest('tbody').attr('id').startsWith('edit') ? 'edit' : 'add';
        recalcTotals(prefix);
    });
    $(document).on('input change', '.item-qty, .item-cost, .item-discount, .item-tax', function () {
        const inEdit = $(this).closest('#purchaseEditModal').length > 0;
        recalcTotals(inEdit ? 'edit' : 'add');
    });
    $(document).on('click', '.remove-purchase-item', function () {
        const $row = $(this).closest('tr');
        const prefix = $row.closest('tbody').attr('id').startsWith('edit') ? 'edit' : 'add';
        $row.remove();
        renumberRows(`#${prefix}PurchaseItemsBody`);
        recalcTotals(prefix);
    });
    $('#addPurchaseItemRow').on('click', function () { addRow('add'); });
    $('#addEditPurchaseItemRow').on('click', function () { addRow('edit'); });
    // ---------- DataTable ----------
    const purchaseTable = table.DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: table.data("url"),
            data: function (d) {
                d.supplier_id = $("#filterPurchaseSupplier").val();
                d.branch_id = $("#filterPurchaseBranch").val();
                d.status = $("#filterPurchaseStatus").val();
                d.date_from = $("#filterPurchaseDateFrom").val();
                d.date_to = $("#filterPurchaseDateTo").val();
            },
        },
        order: [[5, "desc"]],
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "purchase_number", name: "purchase_number" },
            { data: "supplier", name: "supplier", orderable: false },
            { data: "supplier_invoice_number", name: "supplier_invoice_number", defaultContent: "—" },
            { data: "branch", name: "branch", orderable: false },
            { data: "purchase_date", name: "purchase_date" },
            { data: "due_date", name: "due_date", defaultContent: "—" },
            { data: "total_amount", name: "total_amount", className: "text-right" },
            { data: "paid_amount", name: "paid_amount", className: "text-right" },
            { data: "balance_amount", name: "balance_amount", className: "text-right" },
            { data: "status", name: "status", orderable: false },
            { data: "action", name: "action", orderable: false, searchable: false, className: "text-right whitespace-nowrap" },
        ],
        dom: '<"overflow-x-auto"t><"flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"ip>',
    });

    $("#purchaseSearch").on("keyup", function () { purchaseTable.search(this.value).draw(); });
    $("#filterPurchaseSupplier, #filterPurchaseBranch, #filterPurchaseStatus, #filterPurchaseDateFrom, #filterPurchaseDateTo").on("change", function () {
        purchaseTable.ajax.reload();
    });

    function resetAddForm() {
        $("#purchaseAddForm")[0].reset();
        $("#add_purchase_date").val(new Date().toISOString().slice(0, 10));
        clearErrors("#purchaseAddForm");
        clearItems('add');
        addRow('add');
        recalcTotals('add');
    }

    $("#openPurchaseAddModal").on("click", function () { resetAddForm(); openModal("#purchaseAddModal"); });
    $("#closePurchaseAddModal, #cancelPurchaseAddModal").on("click", function () { resetAddForm(); closeModal("#purchaseAddModal"); });
    $("#closePurchaseViewModal, #closePurchaseViewFooter").on("click", function () { if (window.__clearPurchasePayments) window.__clearPurchasePayments(); closeModal("#purchaseViewModal"); });
    $("#closePurchaseEditModal, #cancelPurchaseEditModal").on("click", function () { $("#purchaseEditForm")[0].reset(); clearErrors("#purchaseEditForm"); clearItems('edit'); closeModal("#purchaseEditModal"); });
    $("#purchaseAddModal, #purchaseViewModal, #purchaseEditModal").on("click", function (e) { if (e.target === this) closeModal("#" + this.id); });

    // ---------- Add ----------
    $("#purchaseAddForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#purchaseAddForm");
        const payload = collectPayload('add');
        if (!payload.items || payload.items.length === 0) {
            $(".items_error").text("Add at least one purchase item.");
            notyf.error("Add at least one purchase item.");
            return;
        }
        const button = $("#savePurchaseBtn");
        button.prop("disabled", true).text("Saving...");
        $.ajax({
            url: routes.add,
            type: "POST",
            headers: ajaxHeaders(),
            data: payload,
            success: function (response) {
                resetAddForm();
                closeModal("#purchaseAddModal");
                notyf.success(response.message || "Purchase created successfully.");
                purchaseTable.ajax.reload(null, false);
            },
            error: function (xhr) { handleAjaxError(xhr, "#purchaseAddForm"); },
            complete: function () { button.prop("disabled", false).text("Save Purchase"); },
        });
    });

    // ---------- View ----------
    function openPurchaseView(id) {
        $.get(routeUrl(routes.view, id), function (response) {
            $("#view_purchase_number").text(displayValue(response.purchase_number));
            $("#view_supplier_invoice_number").text(displayValue(response.supplier_invoice_number));
            $("#view_status").html(`<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusClass(response.status)}">${escapeHtml((response.status || 'draft').charAt(0).toUpperCase() + (response.status || 'draft').slice(1))}</span>`);
            $("#view_supplier_name").text(displayValue(response.supplier_name));
            $("#view_branch_name").text(displayValue(response.branch_name));
            $("#view_user_name").text(displayValue(response.user_name));
            $("#view_purchase_date").text(displayValue(response.purchase_date_display || response.purchase_date));
            $("#view_due_date").text(displayValue(response.due_date_display || response.due_date));
            $("#view_received_at").text(displayValue(response.received_at));
            $("#view_notes").text(displayValue(response.notes));
            $("#view_subtotal").text(money(response.subtotal));
            $("#view_discount_amount").text(money(response.discount_amount));
            $("#view_tax_amount").text(money(response.tax_amount));
            $("#view_total_amount").text(money(response.total_amount));
            $("#view_paid_amount").text(money(response.paid_amount));
            $("#view_balance_amount").text(money(response.balance_amount));

            const rows = (response.items || []).map((item, i) => `
                <tr>
                    <td class="px-3 py-2 text-gray-500">${i + 1}</td>
                    <td class="px-3 py-2"><div class="font-medium text-gray-800">${escapeHtml(item.product_name || '')}</div><div class="text-xs text-gray-500">${escapeHtml(item.product_sku || 'No SKU')}</div></td>
                    <td class="px-3 py-2">${escapeHtml(item.batch_number || '—')}${item.batch_expiry_date ? `<div class="text-xs text-gray-500">Exp: ${escapeHtml(item.batch_expiry_date)}</div>` : ''}</td>
                    <td class="px-3 py-2 text-right">${Number(item.quantity || 0).toFixed(3)}</td>
                    <td class="px-3 py-2 text-right">${Number(item.received_quantity || 0).toFixed(3)}</td>
                    <td class="px-3 py-2 text-right">${money(item.unit_cost)}</td>
                    <td class="px-3 py-2 text-right">${money(item.gross_amount)}</td>
                    <td class="px-3 py-2 text-right">${money(item.discount_amount)}</td>
                    <td class="px-3 py-2 text-right">${money(item.tax_amount)}</td>
                    <td class="px-3 py-2 text-right font-medium">${money(item.line_total)}</td>
                </tr>`).join('');
            $("#viewPurchaseItemsBody").html(rows || '<tr><td colspan="10" class="px-3 py-4 text-center text-sm text-gray-500">No items.</td></tr>');

            if (window.__initPurchasePayments) {
                window.__initPurchasePayments(response);
            }
            openModal("#purchaseViewModal");
        }).fail(function (xhr) { handleAjaxError(xhr, null); });
    }
    window.__openPurchaseView = openPurchaseView;

    $(document).on("click", ".view-purchase", function () {
        openPurchaseView($(this).data("id"));
    });

    if (window.__initialPurchaseViewId) {
        openPurchaseView(window.__initialPurchaseViewId);
    }

    function statusClass(status) {
        switch (status) {
            case 'received': return 'bg-green-100 text-green-700';
            case 'finalized': return 'bg-blue-100 text-blue-700';
            case 'cancelled': return 'bg-red-100 text-red-700';
            default: return 'bg-amber-100 text-amber-700';
        }
    }

    // ---------- Edit ----------
    $(document).on("click", ".edit-purchase", function () {
        const id = $(this).data("id");
        $.get(routeUrl(routes.edit, id), function (response) {
            clearErrors("#purchaseEditForm");
            $("#purchaseEditForm").attr("action", routeUrl(routes.update, id));
            $("#edit_purchase_number").val(response.purchase_number || "");
            $("#edit_status").val((response.status || "draft").charAt(0).toUpperCase() + (response.status || "draft").slice(1));
            $("#edit_branch_id").val(response.branch_id || "");
            $("#edit_supplier_id").val(response.supplier_id || "");
            $("#edit_supplier_invoice_number").val(response.supplier_invoice_number || "");
            $("#edit_purchase_date").val(response.purchase_date || "");
            $("#edit_due_date").val(response.due_date || "");
            $("#edit_paid_amount_display").text(money(response.paid_amount));
            $("#edit_notes").val(response.notes || "");
            $("#edit_paid_balance").text("Paid: " + money(response.paid_amount) + " — Balance: " + money(response.balance_amount));
            clearItems('edit');
            (response.items || []).forEach(item => addRow('edit', item));
            if (!(response.items || []).length) addRow('edit');
            recalcTotals('edit');
            openModal("#purchaseEditModal");
        }).fail(function (xhr) { handleAjaxError(xhr, null); });
    });

    $("#purchaseEditForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#purchaseEditForm");
        const payload = collectPayload('edit');
        if (!payload.items || payload.items.length === 0) {
            $(".items_error").text("Add at least one purchase item.");
            notyf.error("Add at least one purchase item.");
            return;
        }
        const form = $(this);
        const button = $("#updatePurchaseBtn");
        button.prop("disabled", true).text("Updating...");
        $.ajax({
            url: form.attr("action"),
            type: "PUT",
            headers: ajaxHeaders(),
            data: payload,
            success: function (response) {
                closeModal("#purchaseEditModal");
                notyf.success(response.message || "Purchase updated successfully.");
                purchaseTable.ajax.reload(null, false);
            },
            error: function (xhr) { handleAjaxError(xhr, "#purchaseEditForm"); },
            complete: function () { button.prop("disabled", false).text("Update Purchase"); },
        });
    });

    // ---------- Delete ----------
    $(document).on("click", ".delete-purchase", function (e) {
        e.preventDefault();
        const id = $(this).data("id");
        Swal.fire({
            title: "Delete this draft purchase?",
            text: "This action cannot be undone.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Yes, delete it",
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                type: "DELETE",
                url: routeUrl(routes.delete, id),
                headers: ajaxHeaders(),
                success: function (response) {
                    notyf.success(response.message || "Purchase deleted successfully.");
                    purchaseTable.ajax.reload(null, false);
                },
                error: function (xhr) { handleAjaxError(xhr, null); },
            });
        });
    });

    // ==================== Purchase Payments (integrated) ====================
    (function () {
    const tableEl = $("#purchaseTable");
    const pRoutes = {
        index: tableEl.data("payment-index-url"),
        store: tableEl.data("payment-store-url"),
        show: tableEl.data("payment-show-url"),
        edit: tableEl.data("payment-edit-url"),
        update: tableEl.data("payment-update-url"),
        destroy: tableEl.data("payment-delete-url"),
        summary: tableEl.data("payment-summary-url"),
    };

    let currentPurchaseId = null;
    let currentPurchaseNumber = '';
    let currentBalance = 0;
    let canAddPayment = false;
    let paymentTable = null;
    let paymentMethodLabels = { cash: 'Cash', bank_transfer: 'Bank Transfer', card: 'Card', cheque: 'Cheque', other: 'Other' };

    function pRoute(tpl, purchaseId, paymentId) {
        return String(tpl || '').replace(':purchase', encodeURIComponent(purchaseId)).replace(':payment', encodeURIComponent(paymentId || ''));
    }
    function openModal(sel) { $(sel).removeClass("hidden").addClass("flex"); }
    function closeModal(sel) { $(sel).addClass("hidden").removeClass("flex"); }
    function clearErrors(form) {
        $(form).find(".payment_method_error,.amount_error,.reference_number_error,.paid_at_error,.notes_error").text("");
    }
    function headers() {
        return { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"), Accept: "application/json" };
    }
    function money(v) {
        const n = Number(v || 0);
        return (n < 0 ? "-$" : "$") + Math.abs(n).toFixed(2);
    }
    function nowLocalDatetime() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }
    function escapeHtml(str) {
        return String(str ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
    function handleErr(xhr, formSelector) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            const errors = xhr.responseJSON.errors;
            if (formSelector) {
                Object.keys(errors).forEach(function (key) {
                    $(formSelector + " ." + key + "_error").text(errors[key][0]);
                });
            }
            Object.values(errors).slice(0, 4).forEach(function (v, i) {
                setTimeout(function () { notyf.error(Array.isArray(v) ? v[0] : v); }, i * 600);
            });
            return;
        }
        if (xhr.status === 403) notyf.error(xhr.responseJSON?.message || "You do not have permission to perform this action.");
        else if (xhr.status === 404) notyf.error(xhr.responseJSON?.message || "Payment or purchase not found.");
        else if (xhr.status === 409) notyf.error(xhr.responseJSON?.message || "This payment cannot be modified.");
        else notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
    }

    function refreshPurchaseSummary(purchaseId) {
        $.get(pRoute(pRoutes.summary, purchaseId), function (s) {
            $("#view_total_amount").text(s.total_amount_display || money(s.total_amount));
            $("#view_paid_amount").text(s.paid_amount_display || money(s.paid_amount));
            $("#view_balance_amount").text(s.balance_amount_display || money(s.balance_amount));
            currentBalance = parseFloat(s.balance_amount || 0);
            canAddPayment = !!s.can_add_payment;
            toggleAddPaymentButton();
            if ($.fn.DataTable.isDataTable("#purchaseTable")) {
                $("#purchaseTable").DataTable().ajax.reload(null, false);
            }
        });
    }

    function toggleAddPaymentButton() {
        if (canAddPayment && currentPurchaseId) {
            $("#openPurchasePaymentAddModal").removeClass("hidden").addClass("inline-flex");
        } else {
            $("#openPurchasePaymentAddModal").addClass("hidden").removeClass("inline-flex");
        }
    }

    function destroyPaymentTable() {
        if (paymentTable) {
            paymentTable.destroy();
            paymentTable = null;
            $("#purchasePaymentTable tbody").empty();
        }
    }

    function initPaymentTable(purchaseId) {
        destroyPaymentTable();
        paymentTable = $("#purchasePaymentTable").DataTable({
            processing: true,
            serverSide: true,
            searching: false,
            ajax: {
                url: pRoute(pRoutes.index, purchaseId),
                data: function (d) {
                    d.payment_method = $("#filterPaymentMethod").val();
                    d.date_from = $("#filterPaymentDateFrom").val();
                    d.date_to = $("#filterPaymentDateTo").val();
                }
            },
            order: [[1, "desc"]],
            columns: [
                { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
                { data: "paid_at", name: "paid_at" },
                { data: "payment_method", name: "payment_method", render: function (data) {
                    return escapeHtml(paymentMethodLabels[data] || data || '-');
                }},
                { data: "reference_number_display", name: "reference_number", orderable: false, defaultContent: "-" },
                { data: "amount", name: "amount", className: "text-right" },
                { data: "recorded_by", name: "recorded_by", orderable: false, defaultContent: "-" },
                { data: "notes", name: "notes", orderable: false, render: function (data) {
                    const v = data || '';
                    return escapeHtml(v.length > 40 ? v.substring(0, 40) + '...' : (v || '-'));
                }},
                { data: "action", name: "action", orderable: false, searchable: false, className: "text-right whitespace-nowrap" },
            ],
            dom: '<"overflow-x-auto"t><"flex flex-col gap-3 border-t border-gray-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"ip>',
        });
    }

    window.__initPurchasePayments = function (purchase) {
        currentPurchaseId = purchase.id;
        currentPurchaseNumber = purchase.purchase_number || '';
        currentBalance = parseFloat(purchase.balance_amount || 0);
        canAddPayment = !!purchase.can_add_payment;
        if (purchase.payment_methods && Object.keys(purchase.payment_methods).length) {
            paymentMethodLabels = purchase.payment_methods;
            const $filter = $("#filterPaymentMethod");
            const selected = $filter.val();
            $filter.empty().append('<option value="">All Methods</option>');
            Object.keys(paymentMethodLabels).forEach(function (key) {
                $filter.append($('<option>').val(key).text(paymentMethodLabels[key]));
            });
            $filter.val(selected);
        }
        toggleAddPaymentButton();
        $("#filterPaymentDateFrom").val('');
        $("#filterPaymentDateTo").val('');
        initPaymentTable(currentPurchaseId);
    };

    window.__clearPurchasePayments = function () {
        currentPurchaseId = null;
        currentPurchaseNumber = '';
        currentBalance = 0;
        canAddPayment = false;
        toggleAddPaymentButton();
        destroyPaymentTable();
    };

    $("#filterPaymentMethod, #filterPaymentDateFrom, #filterPaymentDateTo").on("change", function () {
        if (paymentTable) paymentTable.ajax.reload();
    });

    function resetAddPaymentForm() {
        $("#purchasePaymentAddForm")[0].reset();
        clearErrors("#purchasePaymentAddForm");
        $("#payment_add_purchase_number").val(currentPurchaseNumber);
        $("#payment_add_outstanding_balance").val(money(currentBalance));
        $("#payment_add_paid_at").val(nowLocalDatetime());
        $("#payment_add_amount").attr('max', currentBalance > 0 ? currentBalance.toFixed(2) : '0.01');
    }

    $("#openPurchasePaymentAddModal").on("click", function () {
        if (!currentPurchaseId || !canAddPayment) {
            notyf.error("This purchase is not eligible for payment.");
            return;
        }
        resetAddPaymentForm();
        openModal("#purchasePaymentAddModal");
    });
    $("#closePurchasePaymentAddModal, #cancelPurchasePaymentAddModal").on("click", function () { closeModal("#purchasePaymentAddModal"); });
    $("#closePurchasePaymentViewModal, #closePurchasePaymentViewFooter").on("click", function () { closeModal("#purchasePaymentViewModal"); });
    $("#closePurchasePaymentEditModal, #cancelPurchasePaymentEditModal").on("click", function () { clearErrors("#purchasePaymentEditForm"); closeModal("#purchasePaymentEditModal"); });
    $("#purchasePaymentAddModal, #purchasePaymentViewModal, #purchasePaymentEditModal").on("click", function (e) {
        if (e.target === this) closeModal("#" + this.id);
    });

    $("#purchasePaymentAddForm").on("submit", function (e) {
        e.preventDefault();
        if (!currentPurchaseId) return;
        clearErrors("#purchasePaymentAddForm");
        const amount = parseFloat($("#payment_add_amount").val() || 0);
        if (amount <= 0) { $("#purchasePaymentAddForm .amount_error").text("Payment amount must be greater than zero."); return; }
        if (amount > currentBalance + 0.0001) { $("#purchasePaymentAddForm .amount_error").text("Payment amount cannot exceed outstanding balance."); return; }

        const btn = $("#savePurchasePaymentBtn");
        btn.prop("disabled", true).text("Saving...");
        $.ajax({
            url: pRoute(pRoutes.store, currentPurchaseId),
            type: "POST",
            headers: headers(),
            data: $(this).serialize(),
            success: function (res) {
                closeModal("#purchasePaymentAddModal");
                notyf.success(res.message || "Payment recorded successfully.");
                if (res.summary) {
                    $("#view_total_amount").text(res.summary.total_amount_display);
                    $("#view_paid_amount").text(res.summary.paid_amount_display);
                    $("#view_balance_amount").text(res.summary.balance_amount_display);
                    currentBalance = parseFloat(res.summary.balance_amount || 0);
                    canAddPayment = !!res.summary.can_add_payment;
                    toggleAddPaymentButton();
                } else {
                    refreshPurchaseSummary(currentPurchaseId);
                }
                if (paymentTable) paymentTable.ajax.reload(null, false);
                if ($.fn.DataTable.isDataTable("#purchaseTable")) $("#purchaseTable").DataTable().ajax.reload(null, false);
            },
            error: function (xhr) { handleErr(xhr, "#purchasePaymentAddForm"); },
            complete: function () { btn.prop("disabled", false).text("Save Payment"); }
        });
    });

    $(document).on("click", ".view-purchase-payment", function () {
        const purchaseId = $(this).data("purchase-id");
        const paymentId = $(this).data("id");
        $.get(pRoute(pRoutes.show, purchaseId, paymentId), function (r) {
            $("#view_payment_purchase_number").text(r.purchase_number || '-');
            $("#view_payment_supplier").text(r.supplier_name || '-');
            $("#view_payment_branch").text(r.branch_name || '-');
            $("#view_payment_method").text(r.payment_method_label || r.payment_method || '-');
            $("#view_payment_amount").text(r.amount_display || money(r.amount));
            $("#view_payment_reference").text(r.reference_number || '-');
            $("#view_payment_paid_at").text(r.paid_at_display || '-');
            $("#view_payment_recorded_by").text(r.recorded_by || '-');
            $("#view_payment_created_at").text(r.created_at || '-');
            $("#view_payment_updated_at").text(r.updated_at || '-');
            $("#view_payment_notes").text(r.notes || '-');
            openModal("#purchasePaymentViewModal");
        }).fail(function (xhr) { handleErr(xhr, null); });
    });

    $(document).on("click", ".edit-purchase-payment", function () {
        const purchaseId = $(this).data("purchase-id");
        const paymentId = $(this).data("id");
        clearErrors("#purchasePaymentEditForm");
        $.get(pRoute(pRoutes.edit, purchaseId, paymentId), function (r) {
            $("#purchasePaymentEditForm").data("purchase-id", purchaseId).data("payment-id", paymentId);
            $("#payment_edit_purchase_number").val(r.purchase_number || '');
            $("#payment_edit_available_balance").val(money(r.available_balance));
            $("#payment_edit_payment_method").val(r.payment_method || '');
            $("#payment_edit_amount").val(parseFloat(r.amount || 0).toFixed(2)).attr('max', parseFloat(r.available_balance || 0).toFixed(2));
            $("#payment_edit_reference_number").val(r.reference_number || '');
            $("#payment_edit_paid_at").val(r.paid_at || '');
            $("#payment_edit_notes").val(r.notes || '');
            openModal("#purchasePaymentEditModal");
        }).fail(function (xhr) { handleErr(xhr, null); });
    });

    $("#purchasePaymentEditForm").on("submit", function (e) {
        e.preventDefault();
        const purchaseId = $(this).data("purchase-id");
        const paymentId = $(this).data("payment-id");
        if (!purchaseId || !paymentId) return;
        clearErrors("#purchasePaymentEditForm");
        const amount = parseFloat($("#payment_edit_amount").val() || 0);
        const max = parseFloat(String($("#payment_edit_available_balance").val()).replace(/[^0-9.-]/g, '') || 0);
        if (amount <= 0) { $("#purchasePaymentEditForm .amount_error").text("Payment amount must be greater than zero."); return; }
        if (amount > max + 0.0001) { $("#purchasePaymentEditForm .amount_error").text("Payment amount cannot exceed the available balance."); return; }

        const btn = $("#updatePurchasePaymentBtn");
        btn.prop("disabled", true).text("Updating...");
        $.ajax({
            url: pRoute(pRoutes.update, purchaseId, paymentId),
            type: "PUT",
            headers: headers(),
            data: $(this).serialize(),
            success: function (res) {
                closeModal("#purchasePaymentEditModal");
                notyf.success(res.message || "Payment updated successfully.");
                if (res.summary) {
                    $("#view_total_amount").text(res.summary.total_amount_display);
                    $("#view_paid_amount").text(res.summary.paid_amount_display);
                    $("#view_balance_amount").text(res.summary.balance_amount_display);
                    currentBalance = parseFloat(res.summary.balance_amount || 0);
                    canAddPayment = !!res.summary.can_add_payment;
                    toggleAddPaymentButton();
                } else {
                    refreshPurchaseSummary(purchaseId);
                }
                if (paymentTable) paymentTable.ajax.reload(null, false);
                if ($.fn.DataTable.isDataTable("#purchaseTable")) $("#purchaseTable").DataTable().ajax.reload(null, false);
            },
            error: function (xhr) { handleErr(xhr, "#purchasePaymentEditForm"); },
            complete: function () { btn.prop("disabled", false).text("Update Payment"); }
        });
    });

    $(document).on("click", ".delete-purchase-payment", function (e) {
        e.preventDefault();
        const purchaseId = $(this).data("purchase-id");
        const paymentId = $(this).data("id");
        Swal.fire({
            title: "Delete this payment?",
            text: "This will recalculate the purchase paid and balance amounts. This action cannot be undone.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Yes, delete it",
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: pRoute(pRoutes.destroy, purchaseId, paymentId),
                type: "DELETE",
                headers: headers(),
                success: function (res) {
                    notyf.success(res.message || "Payment deleted successfully.");
                    if (res.summary) {
                        $("#view_total_amount").text(res.summary.total_amount_display);
                        $("#view_paid_amount").text(res.summary.paid_amount_display);
                        $("#view_balance_amount").text(res.summary.balance_amount_display);
                        currentBalance = parseFloat(res.summary.balance_amount || 0);
                        canAddPayment = !!res.summary.can_add_payment;
                        toggleAddPaymentButton();
                    } else {
                        refreshPurchaseSummary(purchaseId);
                    }
                    if (paymentTable) paymentTable.ajax.reload(null, false);
                    if ($.fn.DataTable.isDataTable("#purchaseTable")) $("#purchaseTable").DataTable().ajax.reload(null, false);
                },
                error: function (xhr) { handleErr(xhr, null); }
            });
        });
    });
})();
});

