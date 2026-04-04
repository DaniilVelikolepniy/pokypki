<?php

try {
    $_settings = new shopRegionsSettingsLegacy();
} catch (waException $exception) {
    return;
}
