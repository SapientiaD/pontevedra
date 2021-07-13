<?php decorate_with('layout_search.php') ?>

<?php echo $form->renderFormTag(url_for(array('module' => 'yazmarc', 'action' => 'query')), array('id' => 'queryForm')) ?>

<?php echo $form->renderHiddenFields() ?>

<?php echo $form->operator->renderRow(); ?>

<?php if (isset($form->authtypecode))
{
    echo $form->authtypecode->renderRow();
}
?>

<?php echo $form->value_mainentry->renderRow(); ?>

<?php echo $form->orderby->renderRow(); ?>


<input class="c-btn c-btn-submit" type="submit" value="<?php echo __('Search') ?>"/>

<?php if (isset($results)) : ?>
<div id="result-container">
<div class="my-navigation">
        <span class="simple-pagination-first"></span>
        <span class="simple-pagination-previous"></span>
        <span class="simple-pagination-page-numbers"></span>
        <span class="simple-pagination-next"></span>
        <span class="simple-pagination-last"></span>
</div>

    <table>
    <?php foreach($results['fields'] as $field) :?>
    <tr class="<?php echo 0 == @++$row % 2 ? 'even' : 'odd' ?>"><td><?php echo $field['field']; ?></td>
        <td>
    <?php foreach($field['subfields'] as $code => $value){
                  echo substr($value,4)."<br/>";
                }
    ?>
        </td>
        <td><a href="#" onclick="cerrar('<?php echo esc_js_no_entities($field['field']); ?>')">Escolla</a></td></tr>
    <?php endforeach; ?>
    </table>


<div class="my-navigation">
        <span class="simple-pagination-first"></span>
        <span class="simple-pagination-previous"></span>
        <span class="simple-pagination-page-numbers"></span>
        <span class="simple-pagination-next"></span>
        <span class="simple-pagination-last"></span>
</div>
<div class="simple-pagination-page-x-of-x"></div>
<div class="simple-pagination-showing-x-of-x"></div>
</div>
<?php else : ?>
    <p><?php echo __('No results'); ?></p>
<?php endif; ?>

</form>
