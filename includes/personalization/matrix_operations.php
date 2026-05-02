<?php
/**
 * MatrixOperations - Sparse matrix operations for collaborative filtering
 */
class MatrixOperations
{
    /**
     * Calculate cosine similarity between two vectors
     */
    public function cosineSimilarity($vectorA, $vectorB)
    {
        // Calculate dot product
        $dotProduct = 0;
        $magnitudeA = 0;
        $magnitudeB = 0;
        
        // Get all keys from both vectors
        $allKeys = array_unique(array_merge(array_keys($vectorA), array_keys($vectorB)));
        
        foreach ($allKeys as $key) {
            $valueA = $vectorA[$key] ?? 0;
            $valueB = $vectorB[$key] ?? 0;
            
            $dotProduct += $valueA * $valueB;
            $magnitudeA += $valueA * $valueA;
            $magnitudeB += $valueB * $valueB;
        }
        
        $magnitudeA = sqrt($magnitudeA);
        $magnitudeB = sqrt($magnitudeB);
        
        if ($magnitudeA == 0 || $magnitudeB == 0) {
            return 0;
        }
        
        $cosineSimilarity = $dotProduct / ($magnitudeA * $magnitudeB);
        
        // Ensure similarity is between 0 and 1
        return max(0, min(1, $cosineSimilarity));
    }

    /**
     * Multiply two matrices (A * B)
     * This is a simplified implementation for sparse matrices represented as associative arrays
     */
    public function multiplyMatrices($matrixA, $matrixB)
    {
        $result = [];
        
        foreach ($matrixA as $row => $rowValues) {
            foreach ($matrixB as $col => $colValues) {
                $sum = 0;
                
                // Find common keys between row and column
                $commonKeys = array_intersect_key($rowValues, $colValues);
                
                foreach ($commonKeys as $key => $value) {
                    $sum += $rowValues[$key] * $colValues[$key];
                }
                
                if ($sum != 0) { // Only store non-zero values for sparsity
                    $result[$row][$col] = $sum;
                }
            }
        }
        
        return $result;
    }

    /**
     * Transpose a matrix
     */
    public function transposeMatrix($matrix)
    {
        $transposed = [];
        
        foreach ($matrix as $row => $rowValues) {
            foreach ($rowValues as $col => $value) {
                $transposed[$col][$row] = $value;
            }
        }
        
        return $transposed;
    }

    /**
     * Normalize a matrix row-wise using L2 normalization
     */
    public function normalizeMatrixRows($matrix)
    {
        $normalized = [];
        
        foreach ($matrix as $row => $rowValues) {
            $sumOfSquares = 0;
            
            // Calculate L2 norm
            foreach ($rowValues as $value) {
                $sumOfSquares += $value * $value;
            }
            
            $norm = sqrt($sumOfSquares);
            
            if ($norm == 0) {
                // If norm is 0, keep the original values (or set to 0)
                $normalized[$row] = $rowValues;
            } else {
                // Normalize each value in the row
                $normalized[$row] = [];
                foreach ($rowValues as $col => $value) {
                    $normalized[$row][$col] = $value / $norm;
                }
            }
        }
        
        return $normalized;
    }

    /**
     * Get a row from a matrix
     */
    public function getMatrixRow($matrix, $rowIndex)
    {
        return $matrix[$rowIndex] ?? [];
    }

    /**
     * Get a column from a matrix
     */
    public function getMatrixColumn($matrix, $colIndex)
    {
        $column = [];
        
        foreach ($matrix as $row => $rowValues) {
            if (isset($rowValues[$colIndex])) {
                $column[$row] = $rowValues[$colIndex];
            }
        }
        
        return $column;
    }

    /**
     * Calculate the dot product of two vectors
     */
    public function dotProduct($vectorA, $vectorB)
    {
        $dotProduct = 0;
        
        // Get all keys from both vectors
        $allKeys = array_unique(array_merge(array_keys($vectorA), array_keys($vectorB)));
        
        foreach ($allKeys as $key) {
            $valueA = $vectorA[$key] ?? 0;
            $valueB = $vectorB[$key] ?? 0;
            
            $dotProduct += $valueA * $valueB;
        }
        
        return $dotProduct;
    }

    /**
     * Calculate the L2 norm of a vector
     */
    public function l2Norm($vector)
    {
        $sumOfSquares = 0;
        
        foreach ($vector as $value) {
            $sumOfSquares += $value * $value;
        }
        
        return sqrt($sumOfSquares);
    }

    /**
     * Add two matrices
     */
    public function addMatrices($matrixA, $matrixB)
    {
        $result = $matrixA; // Start with matrix A values
        
        foreach ($matrixB as $row => $rowValues) {
            if (!isset($result[$row])) {
                $result[$row] = [];
            }
            
            foreach ($rowValues as $col => $value) {
                $result[$row][$col] = ($result[$row][$col] ?? 0) + $value;
                
                // Remove if the result is effectively zero
                if (abs($result[$row][$col]) < 1e-10) {
                    unset($result[$row][$col]);
                    
                    // Remove the row if it's now empty
                    if (empty($result[$row])) {
                        unset($result[$row]);
                    }
                }
            }
        }
        
        return $result;
    }

    /**
     * Multiply a matrix by a scalar
     */
    public function scalarMultiply($matrix, $scalar)
    {
        $result = [];
        
        foreach ($matrix as $row => $rowValues) {
            foreach ($rowValues as $col => $value) {
                $resultValue = $value * $scalar;
                
                // Only store non-zero values for sparsity
                if (abs($resultValue) >= 1e-10) {
                    $result[$row][$col] = $resultValue;
                }
            }
        }
        
        return $result;
    }
}