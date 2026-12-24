$(document).ready(function () {
    const table = $("#supplierTable");
    const routes = {
        add: table.data("add-url"),
        view: table.data("view-url"),
        edit: table.data("edit-url"),
        update: table.data("update-url"),
        status: table.data("status-url"),
        delete: table.data("delete-url"),
    };

    function routeUrl(template, id) {
        return template.replace(":id", encodeURIComponent(id));
    }

    function openModal(selector) {
        $(selector).removeClass("hidden").addClass("flex");
    }

    function closeModal(selector) {
        $(selector).addClass("hidden").removeClass("flex");
    }

    function clearErrors(formSelector) {
        $(formSelector)
            .find("span")
            .filter(function () {
                return /_error$/.test($(this).attr("class") || "");
            })
            .text("");
    }

    function ajaxHeaders() {
        return {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            Accept: "application/json",
        };
    }

    function handleAjaxError(xhr, formSelector) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
            const errorMessages = [];
            $.each(xhr.responseJSON.errors, function (key, value) {
                if (formSelector) {
                    $(formSelector + " ." + key + "_error").text(value[0]);
                }
                errorMessages.push(value[0]);
            });
            errorMessages.forEach(function (message, index) {
                setTimeout(function () {
                    notyf.error(message);
                }, index * 800);
            });
            return;
        }

        if (xhr.status === 403) {
            notyf.error(xhr.responseJSON?.message || "You do not have permission to perform this action.");
        } else if (xhr.status === 404) {
            notyf.error(xhr.responseJSON?.message || "Supplier not found.");
        } else if (xhr.status === 500) {
            notyf.error(xhr.responseJSON?.message || "Server error. Please try again.");
        } else {
            notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
        }
    }

    function displayValue(value) {
        return value || "—";
    }

    // Add modal
    $("#openSupplierAddModal").on("click", function () {
        $("#supplierAddForm")[0].reset();
        clearErrors("#supplierAddForm");
        openModal("#supplierAddModal");
    });

    $("#closeSupplierAddModal, #cancelSupplierAddModal").on("click", function () {
        $("#supplierAddForm")[0].reset();
        clearErrors("#supplierAddForm");
        closeModal("#supplierAddModal");
    });

    // View modal
    $("#closeSupplierViewModal, #closeSupplierViewFooter").on("click", function () {
        closeModal("#supplierViewModal");
    });

    // Edit modal
    $("#closeSupplierEditModal, #cancelSupplierEditModal").on("click", function () {
        $("#supplierEditForm")[0].reset();
        clearErrors("#supplierEditForm");
        closeModal("#supplierEditModal");
    });

    // Backdrop close
    $("#supplierAddModal, #supplierViewModal, #supplierEditModal").on("click", function (e) {
        if (e.target === this) {
            closeModal("#" + this.id);
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeModal("#supplierAddModal");
            closeModal("#supplierViewModal");
            closeModal("#supplierEditModal");
        }
    });

    // DataTable
    let supplierTable = table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: table.data("url"),
            type: "GET",
            headers: ajaxHeaders(),
            data: function (d) {
                d.is_active = $("#filterSupplierStatus").val();
                d.city = $("#filterSupplierCity").val();
            },
        },
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "contact_person", name: "contact_person", orderable: true, searchable: true },
            { data: "phone", name: "phone", orderable: false, searchable: true },
            { data: "email", name: "email", orderable: false, searchable: true },
            { data: "city", name: "city", orderable: true, searchable: true },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
        ],
    });

    $("#filterSupplierStatus, #filterSupplierCity").on("change", function () {
        supplierTable.ajax.reload(null, false);
    });

    let searchTimer;
    $("#supplierSearch").on("input", function () {
        clearTimeout(searchTimer);
        const value = $(this).val();
        searchTimer = setTimeout(function () {
            supplierTable.search(value).draw();
        }, 300);
    });

    // Add Supplier
    $("#supplierAddForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#supplierAddForm");

        const form = $(this);
        const button = $("#saveSupplierBtn");
        button.prop("disabled", true).text("Saving...");

        $.ajax({
            url: form.attr("action"),
            type: "POST",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#supplierAddModal");
                form[0].reset();
                notyf.success(response.message || "Supplier created successfully.");
                supplierTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#supplierAddForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Save Supplier");
            },
        });
    });

    // View Supplier
    $(document).on("click", ".view-supplier", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.view, id),
            headers: ajaxHeaders(),
            success: function (response) {
                $("#view_supplier_name").text(displayValue(response.name));
                $("#view_supplier_contact_person").text(displayValue(response.contact_person));
                $("#view_supplier_phone").text(displayValue(response.phone));
                $("#view_supplier_email").text(displayValue(response.email));
                $("#view_supplier_city").text(displayValue(response.city));
                $("#view_supplier_address").text(displayValue(response.address));
                $("#view_supplier_notes").text(displayValue(response.notes));
                $("#view_supplier_created_at").text(displayValue(response.created_at));
                $("#view_supplier_updated_at").text(displayValue(response.updated_at));
                $("#view_supplier_status").html(
                    response.is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>',
                );
                openModal("#supplierViewModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Edit Supplier
    $(document).on("click", ".edit-supplier", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.edit, id),
            headers: ajaxHeaders(),
            success: function (response) {
                clearErrors("#supplierEditForm");
                $("#supplierEditForm").attr("action", routeUrl(routes.update, id));
                ["name", "contact_person", "phone", "email", "city", "address", "notes"].forEach(function (field) {
                    $("#supplierEditForm [name='" + field + "']").val(response[field] || "");
                });
                $("#supplierEditForm input[type='checkbox'][name='is_active']").prop("checked", Boolean(response.is_active));
                openModal("#supplierEditModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Update Supplier
    $("#supplierEditForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#supplierEditForm");

        const form = $(this);
        const button = $("#updateSupplierBtn");
        button.prop("disabled", true).text("Updating...");

        $.ajax({
            url: form.attr("action"),
            type: "PUT",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#supplierEditModal");
                notyf.success(response.message || "Supplier updated successfully.");
                supplierTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#supplierEditForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Update Supplier");
            },
        });
    });

    // Activate / Deactivate
    $(document).on("click", ".toggle-supplier-status", function (e) {
        e.preventDefault();
        const button = $(this);
        const id = button.data("id");
        const nextState = !Boolean(Number(button.data("is-active")));

        button.prop("disabled", true);

        $.ajax({
            type: "PATCH",
            url: routeUrl(routes.status, id),
            headers: ajaxHeaders(),
            data: { is_active: nextState ? 1 : 0 },
            success: function (response) {
                notyf.success(response.message || "Supplier status updated successfully.");
                supplierTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
            complete: function () {
                button.prop("disabled", false);
            },
        });
    });

    // Delete Supplier
    $(document).on("click", ".delete-supplier", function () {
        const id = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this supplier!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#6b7280",
            confirmButtonText: "Yes, delete it!",
            cancelButtonText: "Cancel",
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                type: "DELETE",
                url: routeUrl(routes.delete, id),
                headers: ajaxHeaders(),
                success: function (response) {
                    notyf.success(response.message || "Supplier deleted successfully.");
                    supplierTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    handleAjaxError(xhr, null);
                },
            });
        });
    });
});
