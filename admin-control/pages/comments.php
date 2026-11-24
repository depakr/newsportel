<?php
$page = 'comment';
$cat = 'comment';
$type = '1';
?>

<article class="module">
    <header>
        <h2>Comments</h2>
    </header>
    <section>
        
        <div class="table-responsive">
            <table class="table table-hover" id="result-list">
               
            </table>
        </div>
        <div class="row">
            <div class="col-md-6 total-news-count">
                <p id="total_count"></p>
            </div>
            <div class="col-md-6">
                <nav aria-label="Page navigation">
                    <ul class="pagination">                      
                        <li class="active"><a href="#" id="1">1</a></li>

                    </ul>
                </nav>
            </div>
        </div>
    </section>
</article>
<?php include 'ajax/pagination-js.php'; ?>
<script>
function change_status(id, value, field, table, tbl_type) {

        if (confirm("Are you sure to perform this action ?")) {
            $.ajax({
                url: "actpages/change_status.php",
                type: "post",
                data: {'id': id, 'value': value, 'field': field, 'table': table, 'tbl_type': tbl_type},
                dataType: "json",
                success: function (response) {
                    if (response.status == 1) {
                        location.reload();
                    }
                }

            });
        }
    }

</script>
