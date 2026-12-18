<?php include   "includes/header.php"; ?>

  <section id="cars" class="catalog-section py-4">


    <div class="products-stage rounded-3 p-3">

      <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3" id="skeleton">


      </div>
      <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="car-grid">
      </div>


      <div class="empty-hint small text-secondary text-center py-2">
      </div>
    </div>

  </section>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="liveToast" class="toast align-items-center"
        role="alert"
        aria-live="assertive"
        aria-atomic="true">

        <div class="d-flex">
            <div class="toast-body"></div>

            <button type="button"
                class="btn-close btn-close-white me-2 m-auto"
                data-bs-dismiss="toast"
                aria-label="Close">
            </button>
        </div>

    </div>
</div>
<?php include  "includes/footer.php"; ?>

