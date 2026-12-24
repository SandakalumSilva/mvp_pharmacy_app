$(document).ready(function () {
    const table = $("#customerTable");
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
            notyf.error(xhr.responseJSON?.message || "Customer not found.");
        } else if (xhr.status === 500) {
            notyf.error(xhr.responseJSON?.message || "Server error. Please try again.");
        } else {
            notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
        }
    }

    function displayValue(value) {
        return value || "—";
    }

    $("#openCustomerAddModal").on("click", function () {
        $("#customerAddForm")[0].reset();
        clearErrors("#customerAddForm");
        openModal("#customerAddModal");
    });

    $("#closeCustomerAddModal, #cancelCustomerAddModal").on("click", function () {
        $("#customerAddForm")[0].reset();
        clearErrors("#customerAddForm");
        closeModal("#customerAddModal");
    });

    $("#closeCustomerViewModal, #closeCustomerViewFooter").on("click", function () {
        closeModal("#customerViewModal");
    });

    $("#closeCustomerEditModal, #cancelCustomerEditModal").on("click", function () {
        $("#customerEditForm")[0].reset();
        clearErrors("#customerEditForm");
        closeModal("#customerEditModal");
    });

    $("#customerAddModal, #customerViewModal, #customerEditModal").on("click", function (e) {
        if (e.target === this) {
            closeModal("#" + this.id);
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeModal("#customerAddModal");
            closeModal("#customerViewModal");
            closeModal("#customerEditModal");
        }
    });

    let customerTable = table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: table.data("url"),
            type: "GET",
            headers: ajaxHeaders(),
            data: function (d) {
                d.is_active = $("#filterCustomerStatus").val();
                d.city = $("#filterCustomerCity").val();
            },
        },
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "phone", name: "phone", orderable: false, searchable: true },
            { data: "email", name: "email", orderable: false, searchable: true },
            { data: "city", name: "city", orderable: true, searchable: true },
            { data: "date_of_birth", name: "date_of_birth", orderable: true, searchable: false },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
        ],
    });

    $("#filterCustomerStatus, #filterCustomerCity").on("change", function () {
        customerTable.ajax.reload(null, false);
    });

    let searchTimer;
    $("#customerSearch").on("input", function () {
        clearTimeout(searchTimer);
        const value = $(this).val();
        searchTimer = setTimeout(function () {
            customerTable.search(value).draw();
        }, 300);
    });

    $("#customerAddForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#customerAddForm");

        const form = $(this);
        const button = $("#saveCustomerBtn");
        button.prop("disabled", true).text("Saving...");

        $.ajax({
            url: form.attr("action"),
            type: "POST",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#customerAddModal");
                form[0].reset();
                notyf.success(response.message || "Customer created successfully.");
                customerTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#customerAddForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Save Customer");
            },
        });
    });

    $(document).on("click", ".view-customer", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.view, id),
            headers: ajaxHeaders(),
            success: function (response) {
                $("#view_customer_name").text(displayValue(response.name));
                $("#view_customer_phone").text(displayValue(response.phone));
                $("#view_customer_email").text(displayValue(response.email));
                $("#view_customer_date_of_birth").text(displayValue(response.date_of_birth_display));
                $("#view_customer_city").text(displayValue(response.city));
                $("#view_customer_address").text(displayValue(response.address));
                $("#view_customer_notes").text(displayValue(response.notes));
                $("#view_customer_created_at").text(displayValue(response.created_at));
                $("#view_customer_updated_at").text(displayValue(response.updated_at));
                $("#view_customer_status").html(
                    response.is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>',
                );
                openModal("#customerViewModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    $(document).on("click", ".edit-customer", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.edit, id),
            headers: ajaxHeaders(),
            success: function (response) {
                clearErrors("#customerEditForm");
                $("#customerEditForm").attr("action", routeUrl(routes.update, id));
                ["name", "phone", "email", "date_of_birth", "city", "address", "notes"].forEach(function (field) {
                    $("#customerEditForm [name='" + field + "']").val(response[field] || "");
                });
                $("#customerEditForm input[type='checkbox'][name='is_active']").prop("checked", Boolean(response.is_active));
                openModal("#customerEditModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    $("#customerEditForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#customerEditForm");

        const form = $(this);
        const button = $("#updateCustomerBtn");
        button.prop("disabled", true).text("Updating...");

        $.ajax({
            url: form.attr("action"),
            type: "PUT",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#customerEditModal");
                notyf.success(response.message || "Customer updated successfully.");
                customerTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#customerEditForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Update Customer");
            },
        });
    });

    $(document).on("click", ".toggle-customer-status", function (e) {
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
                notyf.success(response.message || "Customer status updated successfully.");
                customerTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
            complete: function () {
                button.prop("disabled", false);
            },
        });
    });

    $(document).on("click", ".delete-customer", function () {
        const id = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this customer!",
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
                    notyf.success(response.message || "Customer deleted successfully.");
                    customerTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    handleAjaxError(xhr, null);
                },
            });
        });
    });
});
