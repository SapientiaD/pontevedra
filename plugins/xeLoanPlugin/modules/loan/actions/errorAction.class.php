<?php


class loanErrorAction extends sfAction
{
  public function execute($request)
  {
    $request->setRequestFormat('xml');
    $this->date = QubitOai::getDate();
  }
}
