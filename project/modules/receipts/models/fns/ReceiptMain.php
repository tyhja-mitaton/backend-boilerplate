<?php

namespace app\modules\receipts\models\fns;

use app\modules\params\models\Param;
use app\modules\receipts\models\Receipt;
use app\modules\receipts\models\ReceiptGTin;
use app\modules\receipts\models\ReceiptPattern;
use app\modules\receipts\models\ReceiptProduct;
use app\modules\receipts\models\ReceiptTin;
use app\modules\profiles\models\Profile;
use Yii;
use yii\db\Exception;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

abstract class ReceiptMain extends Receipt
{
    public array $checkRules = [
        'maxSum' => 123123999324231, //максимальная сумма в копейках
        'minSum' => 30000, //минимальная сумма в чеке в копейках
        'checkSumBeforeFns' => false, //проверку суммы чека до отправки ФНС
        'rejectOnReceiptTinNotExists' => true, //отклонить если ИНН не найден в списке
        'autoActionOnBlackProduct' => 'none', //автоматическое действие при нахождении продукта из черного списка, none-ничего не делать reject-отклонить frod-отметить как фрод
        'minPromotionalProductCount' => 0.001, //минимально кол-во акционного товара для автоматического принятия чека
        'minPromotionalProductSum' => 30000, //минимальная сумма в копейках акционного товара для автоматического принятия чека
        'rejectOnRegionNotExists' => false, //отклонить если регион не найден в списке
        'rejectOnStoreNotExists' => true, //отклонить если магазин не найден в списке
        'rejectOnPrepaid' => true, //отклонить если предоплата
        'rejectOnDelivery' => false, //отклонить если доставка
    ];

    public static array $storeNames = [
        'магнит',
        'тандер',
        '"магнит"',
        '"тандер"'
    ];

    abstract function check();

    /**
     * @throws Exception
     */
    public function mainCheck($content): ?bool
    {
        if ($content['items']) {
            ReceiptProduct::deleteAll(['receipt_id' => $this->id]);
            $names = [];
            foreach ($content['items'] as $item) {
                $receiptProduct = new ReceiptProduct();
                if (!ArrayHelper::keyExists('name', $item)) {
                    $item['name'] = 'Без названия';
                }
                $name = @preg_replace('/\s+/', ' ', @str_replace('"', '/', $item['name']));
                if (ArrayHelper::keyExists('productCodeNew', $item) && ArrayHelper::keyExists('ean13', $item['productCodeNew']) && ArrayHelper::keyExists('gtin', $item['productCodeNew']['ean13'])) {
                    $receiptProduct->gtin = $item['productCodeNew']['ean13']['gtin'];
                }
                $receiptProduct->name = $name;
                $receiptProduct->quantity = $item['quantity'];
                $receiptProduct->sum = $item['sum'];
                $receiptProduct->price = $item['price'];
                $receiptProduct->payment_type = $item['paymentType'] ?? '';
                $receiptProduct->receipt_id = $this->id;
                $receiptProduct->profile_id = $this->profile->id;
                //$receiptProduct->data = Json::encode($item);
                $receiptProduct->save();
                $names[] = $receiptProduct->name;
            }
            $this->updateAttributes([
                'product_names' => implode(',', $names)
            ]);
        }

        if (@strlen($content['userInn']) > 0) {
            $this->updateAttributes([
                'tin' => @trim($content['userInn']),
            ]);
        }
        if (@strlen($content['fiscalDriveNumber']) > 0) {
            $this->updateAttributes([
                'fdn' => @trim($content['fiscalDriveNumber']),
            ]);
        }
        if (@strlen($content['region']) > 0) {
            $region = (int)@trim($content['region']);
            $regionType = self::REGION_TYPE_NONE;
            if (ArrayHelper::keyExists($region, self::REGION_MAP)) {
                $regionType = self::REGION_TYPE_FIND;
            }
            $this->updateAttributes([
                'region' => $region,
                'region_type' => $regionType
            ]);
            $this->profile->updateAttributes([
                'receipt_region' => $region,
                'receipt_region_type' => $regionType
            ]);
        }
        if (@strlen($content['user']) > 0) {
            $this->updateAttributes([
                'store' => @trim($content['user']),
            ]);
        }

        $this->findCity($content);

        if (@strlen($content['totalSum']) > 0) {
            $this->updateAttributes([
                'sum' => @trim($content['totalSum']),
            ]);
        }
        //Проверка на возврат чека
        if (@strlen($content['operationType']) > 0 && $content['operationType'] != 1) {
            $this->changeStatus(self::STATUS_REJECTED, 'Обратитесь в техническую поддержку', [
                'frod' => 'yes',
                'frod_desc' => 'Возврат товара'
            ]);
            return false;
        }

        $this->refresh();

        //Если есть предоплата в чеке, записываем это в причину отклонения и проверяем дальше
        if ($this->checkRules['rejectOnPrepaid'] && $content['prepaidSum'] > 0 && $this->tin != 9705118142) {
            $this->changeStatus(self::STATUS_REJECTED, 'В чеке присутствует предоплата', [
                'frod' => 'yes',
                'frod_desc' => 'Предоплата'
            ]);
//            $this->updateAttributes([
//                'status' => self::STATUS_CHEKING,
//                'checking_reason' => 'Предоплата в чеке'
//            ]);
            return false;
        }
        /*if (@strlen($content['userInn']) > 0) {
            $receiptTinExists = ReceiptTin::find()->andWhere(['tin' => $content['userInn']])->one();
            if (!$receiptTinExists) {
                $items3 = $content['items'];
                if (is_array($items3)) {
                    foreach ($items3 as $i3) {
                        if (ArrayHelper::keyExists('providerInn', $i3)) {
                            $receiptTinExists = ReceiptTin::find()->andWhere(['tin' => $i3['providerInn']])->one();
                            if ($receiptTinExists) {
                                $this->updateAttributes([
                                    'tin' => @trim($i3['providerInn']),
                                ]);
                                break;
                            }
                        }
                    }
                }
            }
        }*/
        return $this->afterFnsCheck();
    }

    /**
     */
    public function beforeFnsCheck(): bool
    {
        if (!$this->qr) {
            $this->updateAttributes([
                'status' => self::STATUS_CHEKING,
                'checking_reason' => 'Не распознан QR-код. Чек на ручной проверке'
            ]);
            return false;
        }
        $parseQR = self::parseQR($this->qr);
        //Если пользователь не активен отклоняем его чек
        if ($this->profile->status != Profile::STATUS_ACTIVE) {
            $this->changeStatus(self::STATUS_REJECTED, 'Пользователь не активен');
            return false;
        }
        //Если пользователю нет 18 лет
//        if ($this->profile->age < 18) {
//            $this->changeStatus(self::STATUS_REJECTED, 'Пользователю меньше 18 лет');
//            return false;
//        }
        //Есть ли чек с таким же QR если есть то отмечаем как дубликат
        $receiptQrExists = self::find()->andWhere(['qr' => $this->qr])->andWhere(['<', 'id', $this->id])->one();
        if ($receiptQrExists) {
            $this->changeStatus(self::STATUS_REJECTED, 'Чек уже зарегистрирован', [
                'dublicate_id' => $receiptQrExists->id,
            ]);
            return false;
        }
        //Если сумма чека не соответсвует правилам отклоняем
        if ($this->checkRules['checkSumBeforeFns'] && ($parseQR['sum'] < $this->checkRules['minSum'] || $parseQR['sum'] > $this->checkRules['maxSum'])) {
            $this->changeStatus(self::STATUS_REJECTED, 'Сумма покупки в чеке не соответствует правилам');
            return false;
        }
        //если сумма чека меньше 55р, то считаем что покупка была за баллы (для акции ашана)
//        if ($parseQR['sum'] < $this->checkRules['minSum']) {
//            $this->changeStatus(self::STATUS_REJECTED, 'Чек был оплачен баллами Ашан');
//            return false;
//        }
        $dateStart = Param::getParam('promoStartDateTime');
        $dateEnd = Param::getParam('promoFinishDateTime');
        //Дата покупки в чеке не соответствует правилам
        if (strtotime($parseQR['date']) < strtotime($dateStart) || strtotime($parseQR['date']) > strtotime($dateEnd)) {
            $this->changeStatus(self::STATUS_REJECTED, 'Дата покупки в чеке не соответствует правилам');
            return false;
        }

        $maxDays = Param::getParam('maxDaysForReceipt');
        if (!empty($maxDays) && $maxDays > 0) {
            //Со времени покупки прошло больше дней чем указано в настройках
            if (strtotime($parseQR['date']) < (strtotime($this->created_at) - $maxDays * 24 * 60 * 60)) {
                $this->changeStatus(self::STATUS_REJECTED, 'Со времени покупки прошло больше времени чем указано в правилах');
                return false;
            }
        }
        return true;
    }

    /**
     * @throws Exception
     */
    public function afterFnsCheck(): ?bool
    {
        $receiptTinExists = ReceiptTin::find()->andWhere(['tin' => $this->tin])->one();
        //Если ИНН не найден в списке, то отклоняем если конечно такая настройка поставлена
        if ($this->checkRules['rejectOnReceiptTinNotExists'] && !$receiptTinExists) {
            if (!empty(Param::getParam(Param::PARAM_ADDED_ALL_PATTERNS)->value)) {
                $this->changeStatus(self::STATUS_REJECTED, 'Магазин не участвует в акции');
            } else {
                $this->changeStatus(self::STATUS_CHEKING, null);
                $this->checking_reason = 'Магазин не участвует в акции';
                $this->save();
            }
        }
        /*Проверка на наличие ИНН чека в чёрном списке*/
        if ($receiptTinExists && $receiptTinExists->status == ReceiptTin::STATUS_BLACK) {
            $this->changeStatus(self::STATUS_REJECTED, 'Обратитесь в техническую поддержку', [
                'frod' => 'yes',
                'frod_desc' => 'ИНН из списка запрещенных'
            ]);
        }

        /* Проверка на товары из запрещенного списка в чеке по gtin */
        $receiptGtins = ReceiptGTin::find()->where(['status' => ReceiptGTin::STATUS_BLACK])->all();
        $gtinBlack = false;
        /* @var $rProduct ReceiptProduct */
        foreach ($this->products as $rProduct) {
            foreach ($receiptGtins as $receiptGtin) {
                $pos = $rProduct->gtinCheck($receiptGtin, 'black');
                if ($pos !== false) {
                    if ($this->checkRules['autoActionOnBlackProduct'] == 'frod') {
                        $this->updateAttributes([
                            'frod' => 'yes',
                            'frod_desc' => 'В чеке есть товар из списка запрещенных'
                        ]);
                        $gtinBlack = true;
                        break;
                    }

                    if ($this->checkRules['autoActionOnBlackProduct'] == 'reject') {
                        $this->changeStatus(self::STATUS_REJECTED, 'Обратитесь в техническую поддержку', [
                            'frod' => 'yes',
                            'frod_desc' => 'В чеке есть товар из списка запрещенных'
                        ]);
                        $gtinBlack = true;
                        break;
                    }
                }
            }
        }
        if ($gtinBlack && ($this->checkRules['autoActionOnBlackProduct'] == 'frod' || $this->checkRules['autoActionOnBlackProduct'] == 'reject')) {
            return false;
        }

        /* Проверка на товары из запрещенного списка в чеке */
        $receiptPatterns = ReceiptPattern::find()->where(['status' => ReceiptPattern::STATUS_BLACK])->all();
        $black = false;
        foreach ($this->products as $rProduct) {
            /* @var $rProduct ReceiptProduct */
            foreach ($receiptPatterns as $receiptPattern) {
                $pos = $rProduct->patternCheck($receiptPattern, 'black');
                if ($pos !== false) {
                    if ($this->checkRules['autoActionOnBlackProduct'] == 'frod') {
                        $this->updateAttributes([
                            'frod' => 'yes',
                            'frod_desc' => 'В чеке есть товар из списка запрещенных'
                        ]);
                        $black = true;
                        break;
                    }

                    if ($this->checkRules['autoActionOnBlackProduct'] == 'reject') {
                        $this->changeStatus(self::STATUS_REJECTED, 'Обратитесь в техническую поддержку', [
                            'frod' => 'yes',
                            'frod_desc' => 'В чеке есть товар из списка запрещенных'
                        ]);
                        $black = true;
                        break;
                    }
                }
            }
        }
        if ($black && ($this->checkRules['autoActionOnBlackProduct'] == 'frod' || $this->checkRules['autoActionOnBlackProduct'] == 'reject')) {
            return false;
        }

        /* Проверка на наличие товаров из разрешенного списка в чеке по gtin */
        $receiptGtins = ReceiptGtin::find()->where(['status' => ReceiptGtin::STATUS_WHITE])->all();

        $promotionalProductCount = 0;
        $promotionalProductSum = 0;
        $promotionalProductExists = false;
        foreach ($this->products as $rProduct) {
            /* @var $rProduct ReceiptProduct */
            foreach ($receiptGtins as $receiptGtin) {
                $pos = $rProduct->gtinCheck($receiptGtin);
                if ($pos !== false && $rProduct->payment_type == 4) {
                    $promotionalProductSum += $rProduct->sum;
                    //если количество позиции более 1, то плюсуем их
                    if ((int)$rProduct->quantity > 1) {
                        $promotionalProductCount += (int)$rProduct->quantity;
                    } else {
                        $promotionalProductCount++;
                    }
                    $promotionalProductExists = true;
                    break;
                }
            }
        }

        if (!$promotionalProductExists) {
            /* Проверка на наличие товаров из разрешенного списка в чеке */
            $receiptPatterns = ReceiptPattern::find()->where(['status' => ReceiptPattern::STATUS_WHITE])->all();

            $delivery = 'no';
            foreach ($this->products as $rProduct) {
                $check = strripos(mb_strtolower(@trim($rProduct->name)), mb_strtolower(@trim('доставка')));
                if ($check !== false && ArrayHelper::isIn($this->tin, ['7825706086', '9722010808'])) {
                    $delivery = 'yes';
                }
                /* @var $rProduct ReceiptProduct */
                foreach ($receiptPatterns as $receiptPattern) {
                    $pos = $rProduct->patternCheck($receiptPattern);
                    if ($pos !== false && $rProduct->payment_type == 4) {
                        $promotionalProductSum += $rProduct->sum;
                        //если количество позиции более 1, то плюсуем их
                        if ((int)$rProduct->quantity > 1) {
                            $promotionalProductCount += (int)$rProduct->quantity;
                        } else {
                            $promotionalProductCount++;
                        }
                        $promotionalProductExists = true;
                        break;
                    }
                }
            }
            $this->updateAttributes([
                'delivery' => $delivery,
            ]);
        }

        $this->updatePromotionalData();

        //Проверка по магазину и региону
        if ($this->checkRules['rejectOnRegionNotExists'] && !$receiptTinExists && !ArrayHelper::keyExists($this->region, self::REGION_MAP)) {
            $this->changeStatus(self::STATUS_REJECTED, 'Регион и ИНН вне списка');
            return false;
        }
//        if ($this->checkRules['rejectOnStoreNotExists'] && !array_intersect(explode(" ", mb_strtolower($this->store)), self::$storeNames)) {
//            $this->changeStatus(self::STATUS_REJECTED, 'Магазин не Магнит');
//            return false;
//        }


        //Если регион не был найден, то идет на проверку
//        if ($this->delivery === 'yes' && !ArrayHelper::keyExists($this->region, self::REGION_MAP)) {
//            $this->updateAttributes(['checking_reason' => 'Регион вне списка']);
//            return false;
//        }

        if (!$this->region) {
            $this->updateAttributes(['region' => $this->regionFind()]);
        }

//        if (!ArrayHelper::keyExists($this->region, self::REGION_MAP)) {
//            $this->changeStatus(self::STATUS_REJECTED, self::REJECT_REASON_12);
//            return false;
//        }
//        if ($this->checkRules['rejectOnDelivery'] && $this->delivery === 'yes') {
//            $this->changeStatus(self::STATUS_REJECTED, 'Доставка');
//            return false;
//        }
        //если в чеке нет акционного продукта, то либо отклоняем, либо оставляем на проверке, в зависимости от настроек
        if ($promotionalProductCount < 1) {
            if (!empty(Param::getParam(Param::PARAM_ADDED_ALL_PATTERNS)->value)) {
                $this->changeStatus(self::STATUS_REJECTED, 'В чеке нет акционного продукта или присутствует предоплата');
            } else {
                $this->changeStatus(self::STATUS_CHEKING, null);
            }
        } else {
            //Сумма покупки в чеке не соответствует правилам
            if ($this->promotional_sum < $this->checkRules['minPromotionalProductSum']) {
                if (!empty(Param::getParam(Param::PARAM_ADDED_ALL_PATTERNS)->value)) {
                    $this->changeStatus(self::STATUS_REJECTED, 'Сумма покупки в чеке не соответствует правилам');
                    return false;
                } else {
                    $this->changeStatus(self::STATUS_CHEKING, null);
                }
            } else {
                $this->changeStatus(self::STATUS_APPROVED, null);
                return true;
            }
        }
        //ограничение на количество акционных товаров от - minPromotionalProductCount
        //ограничение на сумму акционных товаров от - minPromotionalProductSum
//        if ($this->promotional_count >= $this->checkRules['minPromotionalProductCount'] && $this->promotional_sum >= $this->checkRules['minPromotionalProductSum']) {
//            $this->changeStatus(self::STATUS_APPROVED, null);
//            return true;
//        }
        return null;
    }

    public function findCity($content)
    {
        // Ищем адрес в чеке
        if (@strlen($content['metadata']['address']) > 0) {
            $address = @trim($content['metadata']['address']);
        } else if (@strlen($content['address']) > 0) {
            $address = @trim($content['address']);
        } else if (@strlen($content['retailPlaceAddress']) > 0) {
            $address = @trim($content['retailPlaceAddress']);
        }

        $dadataData = [];

        // Если нашли адрес
        if (@strlen($address) > 0) {
            // Пытаемся получить данные по индексу
            $postalCode = explode(',', $address)[0] ?? '';
            if (is_numeric($postalCode) && @strlen($postalCode) == 6) {
                $dadataData = Yii::$app->dadata->client->suggest('postal_unit', $postalCode);
                $address = trim(str_replace($postalCode . ',', '', $address));
            }
            // Если не удалось - пытаемся получить данные по адресу
            if (empty($this->getDadataCity($dadataData))) {
                $dadataData = $this->findCityByAddress($address);
            }
        }
        if (empty($this->getDadataCity($dadataData))) {
            // Если не нашли адрес - пытаемся получить данные по IP
            if (isset(Yii::$app->request->userIP)) {
                $dadataData = Yii::$app->dadata->client->iplocate(Yii::$app->request->userIP);
            } elseif (!empty($this->ip)) {
                $dadataData = Yii::$app->dadata->client->iplocate($this->ip);
            }
        }

        $city = $this->getDadataCity($dadataData);

        // Если не удалось определить город, сохраняем "НЕ ОПРЕДЕЛЁН", в качестве флага для модератора
        if (empty($city)) {
            $city = 'НЕ ОПРЕДЕЛЁН';
        }

        $this->updateAttributes([
            'city' => $city,
        ]);
    }

    private function findCityByAddress($address)
    {
        $dadataData = Yii::$app->dadata->client->suggest('address', $address);
        if (!isset($dadataData[0]['data']['city_with_type'])) {
            $address = explode(',', $address);
            if (count($address) > 2) {
                array_pop($address);
                $address = implode(',', $address);
                return $this->findCityByAddress($address);
            }
        }
        return $dadataData;
    }

    private function getDadataCity($dadataData)
    {
        // Если удалось получить данные, достаём сведения о городе
        if (isset($dadataData[0]['data']['city_with_type'])) {
            return $dadataData[0]['data']['city_with_type'];
        } elseif (isset($dadataData['data']['city_with_type'])) {
            return $dadataData['data']['city_with_type'];
        } elseif (isset($dadataData[0]['data']['settlement_with_type'])) {
            return $dadataData[0]['data']['settlement_with_type'];
        } elseif (isset($dadataData['data']['settlement_with_type'])) {
            return $dadataData['data']['settlement_with_type'];
        }
        return null;
    }
}
