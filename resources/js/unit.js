$(document).ready(function () {
    const table = $("#unitTable");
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
            notyf.error("Unit not found.");
        } else {
            notyf.error(xhr.responseJSON?.message || "Something went wrong. Please try again.");
        }
    }

    // Add modal
    $("#openUnitAddModal").on("click", function () {
        $("#unitAddForm")[0].reset();
        clearErrors("#unitAddForm");
        openModal("#unitAddModal");
    });

    $("#closeUnitAddModal, #cancelUnitAddModal").on("click", function () {
        $("#unitAddForm")[0].reset();
        clearErrors("#unitAddForm");
        closeModal("#unitAddModal");
    });

    // View modal
    $("#closeUnitViewModal, #closeUnitViewFooter").on("click", function () {
        closeModal("#unitViewModal");
    });

    // Edit modal
    $("#closeUnitEditModal, #cancelUnitEditModal").on("click", function () {
        $("#unitEditForm")[0].reset();
        clearErrors("#unitEditForm");
        closeModal("#unitEditModal");
    });

    // Backdrop close
    $("#unitAddModal, #unitViewModal, #unitEditModal").on("click", function (e) {
        if (e.target === this) {
            closeModal("#" + this.id);
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeModal("#unitAddModal");
            closeModal("#unitViewModal");
            closeModal("#unitEditModal");
        }
    });

    // DataTable
    let unitTable = table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: table.data("url"),
            type: "GET",
            headers: ajaxHeaders(),
            data: function (d) {
                d.is_active = $("#filterUnitStatus").val();
            },
        },
        columns: [
            { data: "DT_RowIndex", name: "DT_RowIndex", orderable: false, searchable: false },
            { data: "name", name: "name" },
            { data: "short_name", name: "short_name" },
            { data: "is_active", name: "is_active", orderable: false, searchable: false },
            { data: "created_at", name: "created_at", orderable: true, searchable: false },
            { data: "action", name: "action", orderable: false, searchable: false },
        ],
    });

    $("#filterUnitStatus").on("change", function () {
        unitTable.ajax.reload(null, false);
    });

    let searchTimer;
    $("#unitSearch").on("input", function () {
        clearTimeout(searchTimer);
        const value = $(this).val();
        searchTimer = setTimeout(function () {
            unitTable.search(value).draw();
        }, 300);
    });

    // Add Unit
    $("#unitAddForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#unitAddForm");

        const form = $(this);
        const button = $("#saveUnitBtn");
        button.prop("disabled", true).text("Saving...");

        $.ajax({
            url: form.attr("action"),
            type: "POST",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#unitAddModal");
                form[0].reset();
                notyf.success(response.message || "Unit created successfully.");
                unitTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#unitAddForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Save Unit");
            },
        });
    });

    // View Unit
    $(document).on("click", ".view-unit", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.view, id),
            headers: ajaxHeaders(),
            success: function (response) {
                $("#view_unit_name").text(response.name || "—");
                $("#view_unit_short_name").text(response.short_name || "—");
                $("#view_unit_created_at").text(response.created_at || "—");
                $("#view_unit_updated_at").text(response.updated_at || "—");
                $("#view_unit_status").html(
                    response.is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>',
                );
                openModal("#unitViewModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Edit Unit
    $(document).on("click", ".edit-unit", function (e) {
        e.preventDefault();
        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.edit, id),
            headers: ajaxHeaders(),
            success: function (response) {
                clearErrors("#unitEditForm");
                $("#unitEditForm").attr("action", routeUrl(routes.update, id));
                $("#edit_unit_name").val(response.name);
                $("#edit_short_name").val(response.short_name);
                $("#unitEditForm input[type='checkbox'][name='is_active']").prop("checked", Boolean(response.is_active));
                openModal("#unitEditModal");
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Update Unit
    $("#unitEditForm").on("submit", function (e) {
        e.preventDefault();
        clearErrors("#unitEditForm");

        const form = $(this);
        const button = $("#updateUnitBtn");
        button.prop("disabled", true).text("Updating...");

        $.ajax({
            url: form.attr("action"),
            type: "PUT",
            headers: ajaxHeaders(),
            data: form.serialize(),
            success: function (response) {
                closeModal("#unitEditModal");
                notyf.success(response.message || "Unit updated successfully.");
                unitTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, "#unitEditForm");
            },
            complete: function () {
                button.prop("disabled", false).text("Update Unit");
            },
        });
    });

    // Activate / Deactivate
    $(document).on("click", ".toggle-unit-status", function (e) {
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
                notyf.success(response.message || "Unit status updated successfully.");
                unitTable.ajax.reload(null, false);
            },
            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
            complete: function () {
                button.prop("disabled", false);
            },
        });
    });

    // Delete Unit
    $(document).on("click", ".delete-unit", function () {
        const id = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this unit!",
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
                    notyf.success(response.message || "Unit deleted successfully.");
                    unitTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    handleAjaxError(xhr, null);
                },
            });
        });
    });
});