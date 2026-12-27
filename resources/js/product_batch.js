$(document).ready(function () {
    const table = $("#productBatchTable");
    const routes = {
        add: table.data("add-url"),
        view: table.data("view-url"),
        edit: table.data("edit-url"),
        update: table.data("update-url"),
        status: table.data("status-url"),
        delete: table.data("delete-url"),
        products: table.data("products-url"),
    };

    function routeUrl(template, id) {
        return template.replace(":id", encodeURIComponent(id));
    }

    function openModal(selector) { $(selector).removeClass("hidden").addClass("flex"); }
    function closeModal(selector) { $(selector).addClass("hidden").removeClass("flex"); }

    function clearErrors(formSelector) {
        $(formSelector).find("span").filter(function () {
            return /_error$/.test($(this).attr("class") || "");
        }).text("");
    }

    function ajaxHeaders() {
        return {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            Accept: "application/json",
        };
    }

    function handleAjaxError(xhr, formSelector) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            if (formSelector) {
                clearErrors(formSelector);
                $.each(xhr.responseJSON.errors, function (key, value) {
                    $(formSelector).find("." + key + "_error").text(value[0]);
                });
            } else {
                const first = Object.values(xhr.responseJSON.errors)[0];
                notyf.error(Array.isArray(first) ? first[0] : "Validation failed.");
            }
            return;
        }
        if (xhr.status === 403) { notyf.error(xhr.responseJSON?.message || "Unauthorized action."); return; }
        if (xhr.status === 404) { notyf.error(xhr.responseJSON?.message || "Product batch not found."); return; }
        notyf.error(xhr.responseJSON?.message || "Something went wrong.");
    }

    function resetButton(button, label) {
        button.prop("disabled", false).text(label);
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/\"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function money(value) {
        const num = Number(value ?? 0);
        return "$" + (Number.isFinite(num) ? num.toFixed(2) : "0.00");
    }

    function expiryBadge(status) {
        const map = {
            "Expired": "bg-red-100 text-red-700",
            "Expiring Soon": "bg-amber-100 text-amber-700",
            "Valid": "bg-green-100 text-green-700",
            "No Expiry Date": "bg-gray-100 text-gray-700",
        };
        const cls = map[status] || "bg-gray-100 text-gray-700";
        return '<span class="rounded-full px-3 py-1 text-xs font-semibold ' + cls + '">' + escapeHtml(status || "—") + '</span>';
    }

    function activeBadge(isActive) {
        return isActive
            ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
            : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
    }

    function resetAddForm() {
        $("#productBatchAddForm")[0].reset();
        $("#add_purchase_price").val("0.00");
        $("#add_selling_price").val("0.00");
        clearErrors("#productBatchAddForm");
    }

    function loadActiveProducts(selectSelector, selectedId) {
        const select = $(selectSelector);
        const current = selectedId ?? select.val();
        $.ajax({
            url: routes.products,
            type: "GET",
            headers: ajaxHeaders(),
            success: function (products) {
                select.find("option:not(:first)").remove();
                (products || []).forEach(function (p) {
                    const label = p.name + (p.sku ? " (" + p.sku + ")" : "");
                    select.append($("<option>", { value: p.id, text: label }));
                });
                if (current) {
                    if (!select.find('option[value="' + current + '"]').length) {
                        // Keep current selection visible for historical/inactive products.
                        select.append($("<option>", { value: current, text: "Current product #" + current }));
                    }
                    select.val(String(current));
                }
            }
        });
    }

    const batchTable = table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: table.data("url"),
            data: function (d) {
                d.product_id = $("#filterBatchProduct").val();
                d.is_active = $("#filterBatchStatus").val();
                d.expiry_status = $("#filterBatchExpiry").val();
            }
        },
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "product_name", name: "product.name" },
            { data: "batch_number", name: "batch_number" },
            { data: "manufacturing_date", name: "manufacturing_date", defaultContent: "—" },
            { data: "expiry_date", name: "expiry_date", defaultContent: "—" },
            { data: "purchase_price", name: "purchase_price", className: "text-right" },
            { data: "selling_price", name: "selling_price", className: "text-right" },
            { data: "expiry_status", name: "expiry_date", orderable: false, searchable: false },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false, className: "text-right" },
        ],
        order: [[2, "desc"]],
        pageLength: 10,
    });



    $("#productBatchSearch").on("keyup", function () {
        batchTable.search($(this).val()).draw();
    });
    $("#filterBatchProduct, #filterBatchStatus, #filterBatchExpiry").on("change", function () {
        batchTable.ajax.reload();
    });

    $("#openProductBatchAddModal").on("click", function () {
        resetAddForm();
        loadActiveProducts("#add_batch_product_id");
        openModal("#productBatchAddModal");
    });
    $("#closeProductBatchAddModal, #cancelProductBatchAddModal").on("click", function () {
        resetAddForm();
        closeModal("#productBatchAddModal");
    });

    $("#closeProductBatchViewModal, #closeProductBatchViewFooter").on("click", function () {
        closeModal("#productBatchViewModal");
    });
    $("#closeProductBatchEditModal, #cancelProductBatchEditModal").on("click", function () {
        clearErrors("#productBatchEditForm");
        closeModal("#productBatchEditModal");
    });

    $("#productBatchAddModal, #productBatchViewModal, #productBatchEditModal").on("click", function (e) {
        if (e.target === this) {
            if (this.id === "productBatchAddModal") { resetAddForm(); }
            if (this.id === "productBatchEditModal") { clearErrors("#productBatchEditForm"); }
            closeModal("#" + this.id);
        }
    });

    $("#productBatchAddForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#productBatchAddForm");
        const button = $("#saveProductBatchBtn");
        button.prop("disabled", true).text("Saving...");
        $.ajax({
            url: routes.add,
            type: "POST",
            headers: ajaxHeaders(),
            data: $(this).serialize(),
            success: function (response) {
                closeModal("#productBatchAddModal");
                resetAddForm();
                batchTable.ajax.reload(null, false);
                notyf.success(response.message || "Product batch created successfully.");
            },
            error: function (xhr) { handleAjaxError(xhr, "#productBatchAddForm"); },
            complete: function () { resetButton(button, "Save Batch"); }
        });
    });

    $(document).on("click", ".view-product-batch", function () {
        const id = $(this).data("id");
        $.ajax({
            url: routeUrl(routes.view, id),
            type: "GET",
            headers: ajaxHeaders(),
            success: function (batch) {
                $("#view_batch_product_name").text(batch.product_name || "—");
                $("#view_batch_product_sku").text(batch.product_sku || "—");
                $("#view_batch_number").text(batch.batch_number || "—");
                $("#view_batch_manufacturing_date").text(batch.manufacturing_date_display || "—");
                $("#view_batch_expiry_date").text(batch.expiry_date_display || "—");
                $("#view_batch_purchase_price").text(money(batch.purchase_price));
                $("#view_batch_selling_price").text(money(batch.selling_price));
                $("#view_batch_expiry_status").html(expiryBadge(batch.expiry_status));
                $("#view_batch_is_active").html(activeBadge(!!batch.is_active));
                $("#view_batch_created_at").text(batch.created_at || "—");
                $("#view_batch_updated_at").text(batch.updated_at || "—");
                openModal("#productBatchViewModal");
            },
            error: function (xhr) { handleAjaxError(xhr); }
        });
    });

    $(document).on("click", ".edit-product-batch", function () {
        const id = $(this).data("id");
        clearErrors("#productBatchEditForm");
        $.ajax({
            url: routeUrl(routes.edit, id),
            type: "GET",
            headers: ajaxHeaders(),
            success: function (batch) {
                $("#productBatchEditForm").attr("action", routeUrl(routes.update, batch.id));
                $("#edit_batch_product_id").val(String(batch.product_id || ""));
                $("#edit_batch_number").val(batch.batch_number || "");
                $("#edit_manufacturing_date").val(batch.manufacturing_date || "");
                $("#edit_expiry_date").val(batch.expiry_date || "");
                $("#edit_purchase_price").val(batch.purchase_price ?? "0.00");
                $("#edit_selling_price").val(batch.selling_price ?? "0.00");
                $("#edit_is_active").prop("checked", !!batch.is_active);
                openModal("#productBatchEditModal");
            },
            error: function (xhr) { handleAjaxError(xhr); }
        });
    });

    $("#productBatchEditForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#productBatchEditForm");
        const button = $("#updateProductBatchBtn");
        button.prop("disabled", true).text("Updating...");
        $.ajax({
            url: $(this).attr("action"),
            type: "POST",
            headers: ajaxHeaders(),
            data: $(this).serialize(),
            success: function (response) {
                closeModal("#productBatchEditModal");
                batchTable.ajax.reload(null, false);
                notyf.success(response.message || "Product batch updated successfully.");
            },
            error: function (xhr) { handleAjaxError(xhr, "#productBatchEditForm"); },
            complete: function () { resetButton(button, "Update Batch"); }
        });
    });

    $(document).on("click", ".toggle-product-batch-status", function () {
        const button = $(this);
        const id = button.data("id");
        const isActive = String(button.data("is-active")) === "1";
        const nextStatus = !isActive;
        const label = nextStatus ? "activate" : "deactivate";

        Swal.fire({
            title: "Are you sure?",
            text: `Do you want to ${label} this batch?`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#2563eb",
            cancelButtonColor: "#6b7280",
            confirmButtonText: `Yes, ${label} it`,
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: routeUrl(routes.status, id),
                type: "PATCH",
                headers: ajaxHeaders(),
                data: { is_active: nextStatus ? 1 : 0 },
                success: function (response) {
                    batchTable.ajax.reload(null, false);
                    notyf.success(response.message || "Batch status updated successfully.");
                },
                error: function (xhr) { handleAjaxError(xhr); }
            });
        });
    });

    $(document).on("click", ".delete-product-batch", function () {
        const id = $(this).data("id");
        Swal.fire({
            title: "Are you sure?",
            text: "This batch will be permanently deleted if it has no inventory or transaction references.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#dc2626",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: routeUrl(routes.delete, id),
                type: "DELETE",
                headers: ajaxHeaders(),
                success: function (response) {
                    batchTable.ajax.reload(null, false);
                    notyf.success(response.message || "Product batch deleted successfully.");
                },
                error: function (xhr) { handleAjaxError(xhr); }
            });
        });
    });
});
