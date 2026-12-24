$(document).ready(function () {
    const table = $("#productTable");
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

    function closeModal(selector) {
        $(selector).addClass("hidden").removeClass("flex");
    }

    function openModal(selector) {
        $(selector).removeClass("hidden").addClass("flex");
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
            notyf.error(
                xhr.responseJSON?.message ||
                    "You do not have permission to perform this action.",
            );
        } else if (xhr.status === 404) {
            notyf.error("Product not found.");
        } else {
            notyf.error(
                xhr.responseJSON?.message ||
                    "Something went wrong. Please try again.",
            );
        }
    }

    // Add Product Modal
    $("#openProductAddModal").on("click", function () {
        $("#productAddForm")[0].reset();
        $("#add_reorder_level").val("0");
        clearErrors("#productAddForm");
        openModal("#productAddModal");
    });

    $("#closeProductAddModal, #cancelProductAddModal").on("click", function () {
        $("#productAddForm")[0].reset();
        clearErrors("#productAddForm");
        closeModal("#productAddModal");
    });

    // View Product Modal
    $("#closeProductViewModal, #closeProductViewFooter").on("click", function () {
        closeModal("#productViewModal");
    });

    // Update Product Modal
    $("#closeProductEditModal, #cancelProductEditModal").on("click", function () {
        $("#productEditForm")[0].reset();
        clearErrors("#productEditForm");
        closeModal("#productEditModal");
    });

    // Backdrop and Escape close for all three modals
    $(
        "#productAddModal, #productViewModal, #productEditModal",
    ).on("click", function (e) {
        if (e.target === this) {
            closeModal("#" + this.id);
        }
    });

    $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
            closeModal("#productAddModal");
            closeModal("#productViewModal");
            closeModal("#productEditModal");
        }
    });

    // Product DataTable (server-side)
    let productTable = table.DataTable({
        processing: true,
        serverSide: true,

        ajax: {
            url: table.data("url"),
            type: "GET",
            headers: ajaxHeaders(),
            data: function (d) {
                d.category_id = $("#filterCategory").val() || "";
                d.unit_id = $("#filterUnit").val() || "";
                // jQuery's param serializer URL-encodes this barcode value exactly once.
                d.barcode = $("#barcodeSearch").val().trim();
            },
        },

        columns: [
            {
                data: "DT_RowIndex",
                name: "DT_RowIndex",
                orderable: false,
                searchable: false,
            },
            { data: "name", name: "name" },
            { data: "generic_name", name: "generic_name" },
            { data: "brand_name", name: "brand_name" },
            { data: "sku", name: "sku" },
            { data: "barcode", name: "barcode" },
            {
                data: "category",
                name: "category",
                orderable: false,
                searchable: true,
            },
            {
                data: "unit",
                name: "unit",
                orderable: false,
                searchable: true,
            },
            {
                data: "reorder_level",
                name: "reorder_level",
                orderable: true,
                searchable: false,
            },
            {
                data: "is_active",
                name: "is_active",
                orderable: false,
                searchable: false,
            },
            {
                data: "action",
                name: "action",
                orderable: false,
                searchable: false,
            },
        ],
    });

    $("#filterCategory, #filterUnit").on("change", function () {
        productTable.ajax.reload(null, false);
    });

    let barcodeSearchTimer;
    $("#barcodeSearch").on("input", function () {
        clearTimeout(barcodeSearchTimer);
        barcodeSearchTimer = setTimeout(function () {
            productTable.search("");
            productTable.ajax.reload(null, false);
        }, 300);
    });

    // Add Product
    $("#productAddForm").on("submit", function (e) {
        e.preventDefault();

        clearErrors("#productAddForm");

        let form = $(this);
        let button = $("#saveProductBtn");

        button.prop("disabled", true).text("Saving...");

        $.ajax({
            url: form.attr("action"),
            type: "POST",
            headers: ajaxHeaders(),
            data: form.serialize(),

            success: function (response) {
                closeModal("#productAddModal");
                form[0].reset();
                notyf.success(response.message || "Product created successfully.");
                productTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                handleAjaxError(xhr, "#productAddForm");
            },

            complete: function () {
                button.prop("disabled", false).text("Save Product");
            },
        });
    });

    // View Product
    $(document).on("click", ".view-product", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.view, id),
            headers: ajaxHeaders(),

            success: function (response) {
                $("#view_name").text(response.name || "—");
                $("#view_generic_name").text(response.generic_name || "—");
                $("#view_brand_name").text(response.brand_name || "—");
                $("#view_sku").text(response.sku || "—");
                $("#view_barcode").text(response.barcode || "—");
                $("#view_category").text(response.category_name || "—");
                $("#view_unit").text(response.unit_name || "—");
                $("#view_prescription_required").text(
                    response.prescription_required ? "Yes" : "No",
                );
                $("#view_reorder_level").text(response.reorder_level || "0.000");
                $("#view_created_at").text(response.created_at || "—");
                $("#view_updated_at").text(response.updated_at || "—");

                $("#view_status").html(
                    response.is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>',
                );

                if (response.barcode_image) {
                    $("#view_barcode_image").attr("src", response.barcode_image);
                    $("#view_barcode_image_wrapper").removeClass("hidden");
                } else {
                    $("#view_barcode_image").attr("src", "");
                    $("#view_barcode_image_wrapper").addClass("hidden");
                }

                openModal("#productViewModal");
            },

            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Edit Product
    $(document).on("click", ".edit-product", function (e) {
        e.preventDefault();

        const id = $(this).data("id");

        $.ajax({
            type: "GET",
            url: routeUrl(routes.edit, id),
            headers: ajaxHeaders(),

            success: function (response) {
                clearErrors("#productEditForm");

                $("#productEditForm").attr("action", routeUrl(routes.update, id));

                $("#edit_name").val(response.name);
                $("#edit_generic_name").val(response.generic_name ?? "");
                $("#edit_brand_name").val(response.brand_name ?? "");
                $("#edit_category_id").val(response.category_id ?? "");
                $("#edit_unit_id").val(response.unit_id ?? "");
                $("#edit_sku").val(response.sku);
                $("#edit_barcode").val(response.barcode ?? "");
                $("#edit_reorder_level").val(response.reorder_level ?? 0);

                $("#productEditForm input[type='checkbox'][name='prescription_required']").prop(
                    "checked",
                    Boolean(response.prescription_required),
                );
                $("#productEditForm input[type='checkbox'][name='is_active']").prop(
                    "checked",
                    Boolean(response.is_active),
                );

                openModal("#productEditModal");
            },

            error: function (xhr) {
                handleAjaxError(xhr, null);
            },
        });
    });

    // Update Product
    $("#productEditForm").on("submit", function (e) {
        e.preventDefault();

        clearErrors("#productEditForm");

        let form = $(this);
        let button = $("#updateProductBtn");

        button.prop("disabled", true).text("Updating...");

        $.ajax({
            url: form.attr("action"),
            type: "PUT",
            headers: ajaxHeaders(),
            data: form.serialize(),

            success: function (response) {
                closeModal("#productEditModal");
                notyf.success(response.message || "Product updated successfully.");
                productTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                handleAjaxError(xhr, "#productEditForm");
            },

            complete: function () {
                button.prop("disabled", false).text("Update Product");
            },
        });
    });

    // Activate / Deactivate Product
    $(document).on("click", ".toggle-product-status", function (e) {
        e.preventDefault();

        const button = $(this);
        const id = button.data("id");
        const nextState = !Boolean(Number(button.data("is-active")));

        button.prop("disabled", true);

        $.ajax({
            type: "PUT",
            url: routeUrl(routes.status, id),
            headers: ajaxHeaders(),
            data: { is_active: nextState ? 1 : 0 },

            success: function (response) {
                notyf.success(
                    response.message || "Product status updated successfully.",
                );
                productTable.ajax.reload(null, false);
            },

            error: function (xhr) {
                handleAjaxError(xhr, null);
            },

            complete: function () {
                button.prop("disabled", false);
            },
        });
    });

    // Delete Product
    $(document).on("click", ".delete-product", function () {
        const id = $(this).data("id");

        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to recover this product!",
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
                    notyf.success(response.message || "Product deleted successfully.");
                    productTable.ajax.reload(null, false);
                },

                error: function (xhr) {
                    handleAjaxError(xhr, null);
                },
            });
        });
    });
});
