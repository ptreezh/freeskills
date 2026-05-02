<?php
/**
 * Sparse matrix operations library for collaborative filtering
 * 
 * This implements sparse matrix operations for collaborative filtering as required by the project.
 */

class SparseMatrix
{
    private $rows = [];
    private $cols = [];
    private $values = [];
    private $numRows = 0;
    private $numCols = 0;

    public function __construct($numRows = 0, $numCols = 0)
    {
        $this->numRows = $numRows;
        $this->numCols = $numCols;
    }

    /**
     * Set a value in the sparse matrix
     */
    public function set($row, $col, $value)
    {
        if ($value != 0) {
            $this->rows["{$row},{$col}"] = $value;
        } else {
            // If setting to zero, remove the entry to maintain sparsity
            unset($this->rows["{$row},{$col}"]);
        }
    }

    /**
     * Get a value from the sparse matrix
     */
    public function get($row, $col)
    {
        return $this->rows["{$row},{$col}"] ?? 0;
    }

    /**
     * Get all non-zero values in the matrix
     */
    public function getNonZeroValues()
    {
        return $this->rows;
    }

    /**
     * Get the dimensions of the matrix
     */
    public function getDimensions()
    {
        return [$this->numRows, $this->numCols];
    }

    /**
     * Convert to a dense matrix representation (use carefully with large matrices)
     */
    public function toDense()
    {
        $dense = array_fill(0, $this->numRows, array_fill(0, $this->numCols, 0));
        
        foreach ($this->rows as $key => $value) {
            list($row, $col) = explode(',', $key);
            $dense[$row][$col] = $value;
        }
        
        return $dense;
    }

    /**
     * Get all values for a specific row
     */
    public function getRow($rowIndex)
    {
        $row = [];
        for ($col = 0; $col < $this->numCols; $col++) {
            $row[$col] = $this->get($rowIndex, $col);
        }
        return $row;
    }

    /**
     * Get all values for a specific column
     */
    public function getCol($colIndex)
    {
        $col = [];
        for ($row = 0; $row < $this->numRows; $row++) {
            $col[$row] = $this->get($row, $colIndex);
        }
        return $col;
    }
}

class MatrixOperations
{
    /**
     * Calculate the dot product of two vectors
     */
    public static function dotProduct($vecA, $vecB)
    {
        if (count($vecA) !== count($vecB)) {
            throw new InvalidArgumentException('Vectors must have the same length');
        }

        $product = 0;
        for ($i = 0; $i < count($vecA); $i++) {
            $product += $vecA[$i] * $vecB[$i];
        }

        return $product;
    }

    /**
     * Calculate the magnitude (Euclidean norm) of a vector
     */
    public static function magnitude($vector)
    {
        $sum = 0;
        foreach ($vector as $value) {
            $sum += $value * $value;
        }
        return sqrt($sum);
    }

    /**
     * Calculate cosine similarity between two vectors
     */
    public static function cosineSimilarity($vecA, $vecB)
    {
        if (count($vecA) !== count($vecB)) {
            throw new InvalidArgumentException('Vectors must have the same length');
        }

        $dotProduct = self::dotProduct($vecA, $vecB);
        $magnitudeA = self::magnitude($vecA);
        $magnitudeB = self::magnitude($vecB);

        if ($magnitudeA == 0 || $magnitudeB == 0) {
            return 0; // Cannot divide by zero
        }

        $cosineSim = $dotProduct / ($magnitudeA * $magnitudeB);

        // Ensure the result is between -1 and 1 due to floating point precision
        return max(-1, min(1, $cosineSim));
    }

    /**
     * Calculate Pearson correlation coefficient between two vectors
     */
    public static function pearsonCorrelation($vecA, $vecB)
    {
        if (count($vecA) !== count($vecB)) {
            throw new InvalidArgumentException('Vectors must have the same length');
        }

        $n = count($vecA);
        if ($n === 0) {
            return 0;
        }

        // Calculate means
        $meanA = array_sum($vecA) / $n;
        $meanB = array_sum($vecB) / $n;

        // Calculate numerator and denominators
        $numerator = 0;
        $sumSqA = 0;
        $sumSqB = 0;

        for ($i = 0; $i < $n; $i++) {
            $diffA = $vecA[$i] - $meanA;
            $diffB = $vecB[$i] - $meanB;

            $numerator += $diffA * $diffB;
            $sumSqA += $diffA * $diffA;
            $sumSqB += $diffB * $diffB;
        }

        $denominator = sqrt($sumSqA * $sumSqB);

        if ($denominator == 0) {
            return 0; // Cannot divide by zero
        }

        return $numerator / $denominator;
    }

    /**
     * Multiply two sparse matrices
     */
    public static function multiplySparseMatrices($matrixA, $matrixB)
    {
        list($rowsA, $colsA) = $matrixA->getDimensions();
        list($rowsB, $colsB) = $matrixB->getDimensions();

        if ($colsA !== $rowsB) {
            throw new InvalidArgumentException('Number of columns in A must equal number of rows in B');
        }

        $result = new SparseMatrix($rowsA, $colsB);

        // Get non-zero values from both matrices
        $valsA = $matrixA->getNonZeroValues();
        $valsB = $matrixB->getNonZeroValues();

        // For each non-zero value in A
        foreach ($valsA as $keyA => $valA) {
            list($rowA, $colA) = explode(',', $keyA);

            // For each non-zero value in B where the row matches colA
            foreach ($valsB as $keyB => $valB) {
                list($rowB, $colB) = explode(',', $keyB);

                if ($colA == $rowB) {
                    $currentVal = $result->get($rowA, $colB);
                    $result->set($rowA, $colB, $currentVal + ($valA * $valB));
                }
            }
        }

        return $result;
    }

    /**
     * Transpose a sparse matrix
     */
    public static function transposeSparseMatrix($matrix)
    {
        list($rows, $cols) = $matrix->getDimensions();
        $transposed = new SparseMatrix($cols, $rows);

        $values = $matrix->getNonZeroValues();
        foreach ($values as $key => $value) {
            list($row, $col) = explode(',', $key);
            $transposed->set($col, $row, $value);
        }

        return $transposed;
    }

    /**
     * Calculate the mean of non-zero values in a sparse matrix row
     */
    public static function rowMean($matrix, $rowIndex)
    {
        $rowValues = [];
        for ($col = 0; $col < $matrix->numCols; $col++) {
            $val = $matrix->get($rowIndex, $col);
            if ($val != 0) {
                $rowValues[] = $val;
            }
        }

        return count($rowValues) > 0 ? array_sum($rowValues) / count($rowValues) : 0;
    }

    /**
     * Normalize a sparse matrix row using z-score normalization
     */
    public static function normalizeRowZScore($matrix, $rowIndex)
    {
        $row = $matrix->getRow($rowIndex);
        
        // Calculate mean and standard deviation
        $nonZeroValues = array_filter($row, function($val) { return $val != 0; });
        if (empty($nonZeroValues)) {
            return $row; // Nothing to normalize
        }
        
        $mean = array_sum($nonZeroValues) / count($nonZeroValues);
        $variance = 0;
        foreach ($nonZeroValues as $val) {
            $variance += pow($val - $mean, 2);
        }
        $stdDev = sqrt($variance / count($nonZeroValues));
        
        if ($stdDev == 0) {
            return $row; // Cannot normalize if std dev is 0
        }
        
        // Apply z-score normalization to non-zero values
        $normalizedRow = $row;
        for ($i = 0; $i < count($row); $i++) {
            if ($row[$i] != 0) {
                $normalizedRow[$i] = ($row[$i] - $mean) / $stdDev;
            }
        }
        
        return $normalizedRow;
    }
}

// Example usage:
// $matrix = new SparseMatrix(5, 5);
// $matrix->set(0, 1, 0.8);
// $matrix->set(1, 2, 0.6);
// $matrix->set(2, 0, 0.9);
//
// $similarity = MatrixOperations::cosineSimilarity($matrix->getRow(0), $matrix->getRow(1));

echo "Sparse matrix operations library for collaborative filtering created.\n";