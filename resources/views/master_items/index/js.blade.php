<script src="https://code.jquery.com/jquery-3.5.1.js"></script>
<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        $('#table').DataTable({
            searching: false,
            order: [[1, 'desc']],
        });
        getData()
    });

    $('.btn-get-data').click(function() {
        getData()
    })

    function getData(){
        $('#loading-filter').show();
        var dataTableObj = $('#table').DataTable();
        dataTableObj.clear().draw();

        $.ajax({
            url: '{{url("master-items/search")}}',
            dataType: 'json',
            tryCount: 0,
            retryLimit: 3,
            data: {
                kode: $('#filter-kode').val(),
                nama: $('#filter-nama').val(),
                hargamin: $('#filter-harga-min').val(),
                hargamax: $('#filter-harga-max').val()
            },
            success: function(results) {
                var data = results.data

                $.each(data, function(index, item) {
                    var fotoHtml = item.foto_url
                        ? `<img src="${item.foto_url}" alt="Foto ${item.nama}" style="max-height: 48px;">`
                        : '-';
                    var viewHtml = `<a href="{{url('master-items/view/')}}/${item.kode}" class="btn btn-primary">View</a>`;

                    dataTableObj.row.add([
                        fotoHtml,
                        item.kode,
                        item.nama,
                        item.jenis,
                        item.harga_beli,
                        item.harga_jual,
                        item.supplier,
                        item.kategori || '-',
                        viewHtml
                    ]).draw(true);
                });
                $('#loading-filter').hide();
            },
            error: function(xhr, textStatus, errorThrown) {
                this.tryCount++;
                if (this.tryCount <= this.retryLimit) {
                    $.ajax(this);
                    return;
                }
                alert('Terjadi kesalahan server, tidak dapat mengambil data')
                $('#loading-filter').hide();

                return;
            }
        })
    }
</script>
