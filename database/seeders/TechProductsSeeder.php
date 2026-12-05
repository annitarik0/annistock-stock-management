<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Electronics catalogue: boards, sensors, actuators, displays and workshop parts,
 * each with a price, stock levels, a description and an illustration.
 * Safe to run more than once: products that already exist (by name) are skipped.
 *
 *   php artisan db:seed --class=TechProductsSeeder --force
 */
class TechProductsSeeder extends Seeder
{
    public const CATALOG = [
        'Microcontroller boards' => [
            ['Arduino Uno R3', 'arduino-uno-r3', 24.90, 42, 10, 'ATmega328P board, 14 digital I/O (6 PWM), 6 analog inputs, 16 MHz, USB-B. The classic board for prototyping and teaching.'],
            ['Arduino Nano', 'arduino-nano', 14.50, 58, 15, 'Breadboard-friendly ATmega328P board, 22 I/O pins, mini-USB, 5 V. Same code as the Uno in a 45 x 18 mm footprint.'],
            ['Arduino Mega 2560', 'arduino-mega-2560', 39.90, 7, 8, 'ATmega2560 board with 54 digital I/O (15 PWM), 16 analog inputs and 4 hardware serial ports. For larger projects and 3D printers.'],
            ['ESP32 DevKit V1', 'esp32-devkit-v1', 9.80, 64, 20, 'Dual-core 240 MHz with Wi-Fi and Bluetooth/BLE, 30 pins, 4 MB flash. Programmable with the Arduino IDE or MicroPython.'],
            ['NodeMCU ESP8266', 'nodemcu-esp8266', 6.90, 35, 15, 'ESP-12E Wi-Fi module on a USB dev board, 11 GPIO, 4 MB flash, CP2102 USB-serial. Cheap entry to IoT.'],
            ['Raspberry Pi Pico', 'raspberry-pi-pico', 5.20, 0, 12, 'RP2040 dual-core Cortex-M0+ at 133 MHz, 264 KB RAM, 2 MB flash, 26 GPIO. C/C++ and MicroPython.'],
            ['Raspberry Pi 4 Model B (4 GB)', 'raspberry-pi-4-4gb', 64.00, 9, 5, 'Quad-core Cortex-A72 1.5 GHz, 4 GB RAM, dual micro-HDMI 4K, Gigabit Ethernet, Wi-Fi 5, 2x USB 3.0.'],
        ],
        'Sensors' => [
            ['HC-SR04 Ultrasonic Sensor', 'hc-sr04-ultrasonic', 2.40, 120, 30, 'Distance measurement from 2 cm to 400 cm, 3 mm accuracy, 5 V, trigger/echo pins.'],
            ['DHT22 Temperature & Humidity Sensor', 'dht22-temp-humidity', 6.50, 18, 20, 'Digital sensor, -40 to 80 °C (±0.5 °C), 0-100% RH (±2%), one-wire output, 3.3-6 V.'],
            ['PIR Motion Sensor HC-SR501', 'pir-hc-sr501', 2.10, 74, 20, 'Passive infrared motion detector, up to 7 m, 120° cone, adjustable delay and sensitivity.'],
            ['10K Potentiometer (pack of 5)', 'potentiometer-10k', 3.20, 46, 15, 'Rotary linear 10 kΩ potentiometers, 3 pins, 6 mm shaft. For analog input and dimmers.'],
        ],
        'Motors & drivers' => [
            ['SG90 Micro Servo', 'sg90-micro-servo', 3.40, 88, 25, '9 g servo, 180° rotation, 1.8 kg·cm torque at 4.8 V, with horns and screws.'],
            ['28BYJ-48 Stepper + ULN2003 Driver', '28byj-48-stepper-uln2003', 4.60, 4, 10, '5 V unipolar geared stepper (1:64), 2048 steps per turn, with ULN2003 driver board and LEDs.'],
            ['L298N Dual Motor Driver', 'l298n-motor-driver', 5.90, 31, 10, 'Dual H-bridge, drives 2 DC motors or 1 stepper, up to 2 A per channel, 5-35 V, onboard 5 V regulator.'],
            ['5V Relay Module (1 channel)', 'relay-module-5v-1ch', 2.30, 66, 20, 'Opto-isolated relay, switches up to 10 A at 250 V AC, status LED, active-low input.'],
        ],
        'Displays' => [
            ['LCD 1602 with I2C Backpack', 'lcd-1602-i2c', 5.40, 27, 10, '16 x 2 character display, green backlight, I2C adapter (2 wires), adjustable contrast.'],
            ['0.96" OLED Display I2C', 'oled-096-i2c', 4.80, 0, 10, '128 x 64 SSD1306 OLED, white/blue, I2C, 3.3-5 V. Sharp text and graphics without a backlight.'],
        ],
        'Prototyping & components' => [
            ['Breadboard 830 points', 'breadboard-830', 3.90, 150, 30, 'Solderless breadboard, 630 tie points plus 200 on the power rails, adhesive back.'],
            ['Jumper Wires Kit (120 pcs)', 'jumper-wires-120', 6.20, 95, 20, '40 male-male, 40 male-female and 40 female-female Dupont wires, 20 cm, mixed colours.'],
            ['Resistor Kit (600 pcs)', 'resistor-kit-600', 7.90, 22, 10, '30 values from 10 Ω to 1 MΩ, 20 of each, 1/4 W metal film, 1% tolerance.'],
            ['LED Assortment 5 mm (100 pcs)', 'led-assortment-5mm', 4.50, 13, 15, 'Red, green, blue, yellow and white 5 mm LEDs, 20 of each, diffused.'],
            ['Electrolytic Capacitor Kit (120 pcs)', 'electrolytic-capacitor-kit', 6.80, 38, 10, '12 values from 1 µF to 470 µF, 10-50 V, in a labelled box.'],
            ['Active Buzzer 5V (pack of 5)', 'active-buzzer-5v', 2.70, 52, 15, 'Built-in oscillator, 2.3 kHz tone at 85 dB, 5 V. Beeps with a single digital pin.'],
        ],
        'Tools & equipment' => [
            ['Digital Multimeter', 'digital-multimeter', 19.90, 11, 5, 'Auto-range DMM: DC/AC voltage, current, resistance, continuity buzzer, diode test, backlit screen.'],
            ['Soldering Iron 60W Kit', 'soldering-iron-60w', 16.50, 3, 5, 'Adjustable 200-450 °C iron with 5 tips, stand, solder wire and desoldering pump.'],
        ],
    ];

    public function run(StockService $stock): void
    {
        $admin = User::where('role', 'admin')->first();
        $added = 0;

        foreach (self::CATALOG as $categoryName => $items) {
            $category = Category::firstOrCreate(['name' => $categoryName], ['slug' => Str::slug($categoryName)]);

            foreach ($items as [$name, $slug, $price, $qty, $min, $description]) {
                if (Product::where('name', $name)->exists()) {
                    continue;
                }

                $product = Product::create([
                    'name' => $name,
                    'price' => $price,
                    'quantity' => $qty,
                    'min_stock' => $min,
                    'category_id' => $category->id,
                    'image' => "images/products/{$slug}.svg",
                    'description' => $description,
                ]);

                if ($admin) {
                    $stock->recordOpening($product, $admin);
                }
                $added++;
            }
        }

        $this->command?->info("Electronics catalogue: {$added} products added.");
    }
}
