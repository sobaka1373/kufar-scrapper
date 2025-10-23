<?php if (!defined('ABSPATH')) exit; ?>

<div class="wrap">
    <h1>Scraper Sandbox</h1>

    <button id="ks-fetch-ads" class="button button-primary">Fetch 10 ads</button>

    <div id="ks-fetch-result" style="margin-top:20px;"></div>

    <h2>Последние объявления из базы</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
        <tr>
            <th>ID</th>
            <th>Kufar ID</th>
            <th>Title</th>
            <th>Price</th>
            <th>Link</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!empty($ads)): ?>
            <?php foreach ($ads as $ad): ?>
                <tr>
                    <td><?php echo esc_html($ad->id); ?></td>
                    <td><?php echo esc_html($ad->kufar_id); ?></td>
                    <td><?php echo esc_html($ad->title); ?></td>
                    <td><?php echo esc_html($ad->price); ?></td>
                    <td><a href="<?php echo esc_url($ad->link); ?>" target="_blank">Ссылка</a></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5">Объявления не найдены</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    jQuery(document).ready(function($){
        $('#ks-fetch-ads').on('click', function(e){
            e.preventDefault();
            $('#ks-fetch-result').html('Загрузка...');

            $.post(ajaxurl, {
                action: 'ks_fetch_ads_ajax'
            }, function(response){
                if(response.success) {
                    $('#ks-fetch-result').html('<strong>Загружено:</strong> ' + response.data.count + ' объявлений.');
                    location.reload(); // обновление таблицы
                } else {
                    $('#ks-fetch-result').html('Ошибка: ' + response.data);
                }
            });
        });
    });
</script>
