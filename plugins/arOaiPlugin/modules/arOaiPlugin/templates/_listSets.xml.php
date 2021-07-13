  <ListSets>
    <?php foreach ($sets as $set) : ?>
      <set>
        <setSpec><?php echo $set['setSpec'] ?></setSpec>
        <setName><?php echo $set['setName'] ?></setName>
      </set>
    <?php endforeach ?>
  </ListSets>
