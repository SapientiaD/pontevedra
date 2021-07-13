<?php

class DepoService
{
  protected $uri;

  public function __construct()
  {
    $this->uri = sfConfig::get('sf_depo_service');
  }

  public function Request()
  {
    return '';
  }

  public function GetCoverImage($identifier)
  {
    $coverimage = false;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $this->uri.'/service/cover/'.$identifier);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $output = curl_exec($ch);

    if (curl_errno($ch))
    {
      error_log('Error sending data to depo middleware');
    }

    $response = json_decode($output);

    if (true === $response->status)
    {

      $coverimage = $response->url->thumbnail;
    }

    curl_close($ch);

    return $coverimage;
  }

  /**
   * @param type $identifier
   *
   * @return array | false
   */
  public function GetCoverImages($identifier)
  {
    $coverimages = array();

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $this->uri.'/service/covers/'.$identifier);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $output = curl_exec($ch);

    if (curl_errno($ch))
    {
      error_log('Error sending data to depo middleware');
    }

    $response = json_decode($output);

    if (true === $response->status)
    {
      if (is_array($response->url))
      {
        $coverimages = $response->url;
      }
      else
      {
        $coverimages[]['thumbnail'] = $response->url->thumbnail;
        $coverimages[]['uso'] = $response->url->cover;
      }
    }
    else
    {
      return false;
    }

    curl_close($ch);

    return $coverimages;
  }

  /**
   * @param text $identifier
   *
   * @return url | false
   *
   * Si existe el recurso devuelve una url a un PDF, en caso contrario devuelve false
   */
  public function getPdfLink($identifier)
  {
    //return false;
    $pdflink = false;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $this->uri.'/service/pdf/'.$identifier);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $output = curl_exec($ch);

    if (curl_errno($ch))
    {
      error_log('Error sending data to depo middleware');
    }

    $response = json_decode($output);

    if (true === $response->status)
    {
      $pdflink = $response->url;
    }

    curl_close($ch);

    return $pdflink;
  }
}
