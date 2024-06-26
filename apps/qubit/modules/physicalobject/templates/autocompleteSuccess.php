<table>
  <tbody>
    <?php foreach ($physicalObjects as $item): ?>
      <?php 
        $phyObj = sfOutputEscaper::unescape($item);
        $criteria = new Criteria();
        $criteria->add(QubitTermI18n::ID, $phyObj->getTypeId());
        $criteria->add(QubitTermI18n::CULTURE, sfContext::getInstance()->getUser()->getCulture());
        $term = QubitTermI18n::getOne($criteria);
      ?>
      <tr class="<?php echo 0 == @++$row % 2 ? 'even' : 'odd' ?>">
        <td>
          <?php echo link_to($phyObj->getPhysicalIdentifier() . " - " . ($term !== null ? $term->getName() : '') . ' ' . render_title($item), array($item, 'module' => 'physicalobject')) ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
