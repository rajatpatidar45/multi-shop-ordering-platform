<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray; //  When you have the data ready in an array format (e.g., fetched from the database or generated manually), and you want to export it as an Excel file.
use Maatwebsite\Excel\Concerns\FromCollection; // This concern is used when you want to export data from an Eloquent collection or a Laravel collection.
use Maatwebsite\Excel\Concerns\WithMapping; // this used to customize or transform the data (getting from eloquent //FromCollection//) of individual rows before they are exported to Excel.
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;


class ExportExcel implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    protected $data;
    protected $heading;

    public function __construct($data, $heading)
    {
        $this->data = $data;
        $this->heading = $heading;
    }

    public function headings(): array
    {
        return $this->heading;
    }

    public function array(): array
    {
        return $this->data;
    }

    public function styles($sheet)
    {
        // Apply bold style to the first row (headings)
        return [
            1 => [
                'font' => ['bold' => true],  // Apply bold to the first row
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,  // Column A width (e.g. for ID)
            'B' => 20,  // Column B width (e.g. for Name)
            'C' => 25,  // Column C width (e.g. for Email)
            'D' => 25,  // Column D width (e.g. for Shop)
            'E' => 25,  // Column D width (e.g. for Event)
            'F' => 25,  // Column D width (e.g. for Campaign)
            'G' => 25,  // Column D width (e.g. for Category)
            'H' => 25,  // Column D width (e.g. for Prize)
            'I' => 25,  // Column D width (e.g. for Prize Type)
            'J' => 45,  // Column D width (e.g. for Unique Code /EAN Code)
            'K' => 20,  // Cost
            'L' => 20,  // Won At 
            'M' => 25,  // Collect Status
            'N' => 20,  // Collect At
            'O' => 20,  // Expiry Status
            'P' => 20,  // Expired At
        ];
    }
}
